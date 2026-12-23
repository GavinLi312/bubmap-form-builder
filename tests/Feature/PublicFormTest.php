<?php

namespace Bubmap\FormBuilder\Tests\Feature;

use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Data\NotificationSettingsData;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Mail\SubmissionReceived;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Workbench\App\Models\User;

/**
 * The public side of a form: the page a visitor sees and the endpoint that
 * accepts their answer.
 */
class PublicFormTest extends TestCase
{
    /**
     * A form a visitor is allowed to see and answer right now.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function publishedForm(array $overrides = []): Form
    {
        return Form::factory()->published()->create($overrides);
    }

    /**
     * The answers the factory's default schema asks for, with an empty
     * honeypot as a person would leave it.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function answers(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'message' => 'The toilets were clean.',
            (string) config('form-builder.submission.honeypot_field') => '',
        ], $overrides);
    }

    /**
     * A schema with a row, a multiple choice and a required consent.
     *
     * @return array<string, mixed>
     */
    private function fullSchema(): array
    {
        return [
            'version' => 1,
            'fields' => [
                [
                    'key' => 'row_1',
                    'type' => 'row',
                    'label' => 'Row',
                    'fields' => [
                        ['key' => 'first_name', 'type' => 'text', 'label' => 'First name', 'required' => true],
                        ['key' => 'last_name', 'type' => 'text', 'label' => 'Last name'],
                    ],
                ],
                [
                    'key' => 'topics',
                    'type' => 'checkboxes',
                    'label' => 'Topics',
                    'options' => [
                        ['value' => 'clean', 'label' => 'Cleanliness'],
                        ['value' => 'access', 'label' => 'Accessibility'],
                    ],
                ],
                [
                    'key' => 'consent',
                    'type' => 'consent',
                    'label' => 'I agree',
                    'required' => true,
                ],
            ],
        ];
    }

    public function test_a_published_form_renders_its_public_page(): void
    {
        $form = $this->publishedForm([
            'name' => 'Contact Us',
            'description' => 'Reach the team',
        ]);

        $this->get(route('forms.show', $form->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Forms/Show')
                ->where('form.id', $form->id)
                ->where('form.name', 'Contact Us')
                ->where('form.slug', 'contact-us')
                ->where('form.description', 'Reach the team')
                ->where('form.status', 'published')
                ->where('form.schema.fields.0.key', 'name')
                ->where('form.settings.submit_label', 'Submit')
                // The notification recipients are the team's private setting.
                ->where('form.settings', fn ($settings): bool => ! array_key_exists('notification', (array) $settings))
                ->where('submitUrl', route('forms.submit', $form->slug))
                ->where('honeypotField', (string) config('form-builder.submission.honeypot_field'))
                ->where('rowColumns', (int) config('form-builder.schema.row_columns'))
            );
    }

    public function test_a_form_that_is_not_published_or_does_not_exist_is_not_found(): void
    {
        $draft = Form::factory()->create();
        $archived = Form::factory()->archived()->create();

        $this->get(route('forms.show', $draft->slug))->assertNotFound();
        $this->get(route('forms.show', $archived->slug))->assertNotFound();
        $this->get(route('forms.show', 'no-such-form'))->assertNotFound();
        $this->post(route('forms.submit', $draft->slug), $this->answers())->assertNotFound();
    }

    public function test_a_published_form_outside_its_window_is_not_found(): void
    {
        $notYetOpen = $this->publishedForm(['opens_at' => now()->addDay()]);
        $alreadyClosed = $this->publishedForm(['closes_at' => now()->subDay()]);
        $openNow = $this->publishedForm([
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
        ]);

        $this->get(route('forms.show', $notYetOpen->slug))->assertNotFound();
        $this->post(route('forms.submit', $notYetOpen->slug), $this->answers())->assertNotFound();
        $this->get(route('forms.show', $alreadyClosed->slug))->assertNotFound();
        $this->get(route('forms.show', $openNow->slug))->assertOk();
    }

    public function test_a_form_that_requires_login_sends_guests_to_the_login_page(): void
    {
        $form = $this->publishedForm([
            'settings' => new FormSettingsData(require_login: true),
        ]);

        $this->get(route('forms.show', $form->slug))
            ->assertRedirect(route('login'));

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('form_submissions', 0);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('forms.show', $form->slug))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug));

        $this->assertDatabaseHas('form_submissions', [
            'form_id' => $form->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_a_visitor_can_submit_a_form(): void
    {
        $form = $this->publishedForm([
            'settings' => new FormSettingsData(success_message: 'Thanks for writing!'),
        ]);

        $this->withHeader('User-Agent', 'TestBrowser/1.0')
            ->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug))
            ->assertSessionHas('form_success', 'Thanks for writing!');

        $submission = FormSubmission::query()->sole();

        $this->assertSame($form->id, $submission->form_id);
        $this->assertSame([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'message' => 'The toilets were clean.',
        ], $submission->data);
        // The entry keeps the schema it was answered against, not a pointer.
        $this->assertSame($form->schema->toArray(), $submission->schema_snapshot->toArray());
        $this->assertSame(SubmissionStatus::New, $submission->status);
        $this->assertSame('jane@example.com', $submission->email);
        $this->assertNull($submission->user_id);
        $this->assertSame('127.0.0.1', $submission->ip);
        $this->assertSame('TestBrowser/1.0', $submission->user_agent);
    }

    public function test_the_default_success_message_is_used_when_the_form_sets_none(): void
    {
        $form = $this->publishedForm();

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug))
            ->assertSessionHas('form_success', __('form-builder::form-builder.messages.submitted'));
    }

    public function test_answers_are_validated_against_the_schema(): void
    {
        $form = $this->publishedForm();

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'name' => '',
            'email' => 'not-an-email',
            'message' => '',
        ]))->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_row_is_validated_and_stored_flat_with_its_choices_and_consent(): void
    {
        $form = $this->publishedForm(['schema' => $this->fullSchema()]);

        // Row children answer under their own keys; a taken option and a
        // required consent are refused where they are wrong.
        $this->post(route('forms.submit', $form->slug), [
            'first_name' => '',
            'topics' => ['clean', 'unknown'],
            'consent' => 'no',
        ])->assertSessionHasErrors(['first_name', 'topics.1', 'consent']);

        $this->assertDatabaseCount('form_submissions', 0);

        $this->post(route('forms.submit', $form->slug), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'topics' => ['clean', 'access'],
            'consent' => '1',
        ])->assertRedirect(route('forms.show', $form->slug));

        $submission = FormSubmission::query()->sole();

        // The answers follow the render order, flattening the row.
        $this->assertSame(['first_name', 'last_name', 'topics', 'consent'], array_keys($submission->data));
        $this->assertSame('Jane', $submission->data['first_name']);
        $this->assertSame(['clean', 'access'], $submission->data['topics']);
        // No email field was asked for, so there is no reply address to keep.
        $this->assertNull($submission->email);
    }

    public function test_a_filled_honeypot_is_rejected(): void
    {
        $form = $this->publishedForm();
        $honeypot = (string) config('form-builder.submission.honeypot_field');

        $this->post(route('forms.submit', $form->slug), $this->answers([$honeypot => 'spam']))
            ->assertSessionHasErrors([
                $honeypot => __('form-builder::form-builder.messages.rejected'),
            ]);

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_form_that_asks_for_turnstile_refuses_a_missing_token(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake();

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertSessionHasErrors([
                'cf-turnstile-response' => __('form-builder::form-builder.messages.turnstile_failed'),
            ]);

        $this->assertDatabaseCount('form_submissions', 0);
        Http::assertNothingSent();
    }

    public function test_a_form_that_asks_for_turnstile_checks_the_token_with_cloudflare(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake(['*' => Http::response(['success' => true])]);

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'cf-turnstile-response' => 'solved-token',
        ]))->assertRedirect(route('forms.show', $form->slug));

        $this->assertDatabaseCount('form_submissions', 1);

        Http::assertSent(fn (Request $request): bool => $request->url() === (string) config('services.turnstile.verify_url')
            && $request['secret'] === 'turnstile-secret'
            && $request['response'] === 'solved-token'
            && $request['remoteip'] === '127.0.0.1');
    }

    public function test_a_form_that_asks_for_turnstile_refuses_a_token_cloudflare_rejects(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake([
            '*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
        ]);

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'cf-turnstile-response' => 'rejected-token',
        ]))->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_form_that_asks_for_turnstile_refuses_when_the_secret_is_missing(): void
    {
        config()->set('services.turnstile.secret', '');
        Http::fake();

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'cf-turnstile-response' => 'solved-token',
        ]))->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('form_submissions', 0);
        Http::assertNothingSent();
    }

    public function test_a_form_that_asks_for_turnstile_refuses_when_cloudflare_errors(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake(['*' => Http::response('', 500)]);

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'cf-turnstile-response' => 'solved-token',
        ]))->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_form_that_asks_for_turnstile_refuses_when_cloudflare_is_unreachable(): void
    {
        Exceptions::fake();
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake(fn () => throw new ConnectionException('Could not connect.'));

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'cf-turnstile-response' => 'solved-token',
        ]))->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('form_submissions', 0);
        Exceptions::assertReported(ConnectionException::class);
    }

    public function test_a_form_that_asks_for_turnstile_refuses_a_non_string_token(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake();

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers([
            'cf-turnstile-response' => ['solved-token'],
        ]))->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('form_submissions', 0);
        Http::assertNothingSent();
    }

    public function test_a_filled_honeypot_skips_the_turnstile_check(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake();

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(turnstile: true),
        ]);
        $honeypot = (string) config('form-builder.submission.honeypot_field');

        $this->post(route('forms.submit', $form->slug), $this->answers([
            $honeypot => 'spam',
            'cf-turnstile-response' => 'solved-token',
        ]))->assertSessionHasErrors([
            $honeypot => __('form-builder::form-builder.messages.rejected'),
        ]);

        $this->assertDatabaseCount('form_submissions', 0);
        Http::assertNothingSent();
    }

    public function test_a_form_without_turnstile_does_not_check_with_cloudflare(): void
    {
        config()->set('services.turnstile.secret', 'turnstile-secret');
        Http::fake();

        $form = $this->publishedForm();

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug));

        $this->assertDatabaseCount('form_submissions', 1);
        Http::assertNothingSent();
    }

    public function test_a_notification_is_queued_for_the_forms_recipients(): void
    {
        Mail::fake();

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(
                notification: new NotificationSettingsData(
                    enabled: true,
                    recipients: ['ops@example.com', 'desk@example.com'],
                ),
            ),
        ]);

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug));

        Mail::assertQueued(SubmissionReceived::class, fn (SubmissionReceived $mail): bool => $mail->hasTo('ops@example.com')
            && $mail->hasTo('desk@example.com')
            && $mail->form->is($form));
    }

    public function test_no_notification_is_sent_when_the_form_does_not_ask_for_one(): void
    {
        Mail::fake();

        $form = $this->publishedForm();

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug));

        Mail::assertNothingQueued();
    }

    public function test_a_mail_failure_does_not_fail_the_submission(): void
    {
        Exceptions::fake();

        $form = $this->publishedForm([
            'settings' => new FormSettingsData(
                notification: new NotificationSettingsData(
                    enabled: true,
                    recipients: ['ops@example.com'],
                ),
            ),
        ]);

        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP is down'));

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug))
            ->assertSessionHas('form_success');

        // The row is already saved, so a mail outage is reported rather than
        // shown to the visitor, who would otherwise send the answer twice.
        $this->assertDatabaseCount('form_submissions', 1);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_the_standalone_page_is_not_found_when_it_is_disabled_while_submissions_still_land(): void
    {
        config()->set('form-builder.public.page_enabled', false);
        $form = $this->publishedForm();

        $this->get(route('forms.show', $form->slug))->assertNotFound();

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(url('/'))
            ->assertSessionHas('form_success');

        $this->assertDatabaseCount('form_submissions', 1);
    }

    public function test_an_embedded_form_sends_the_visitor_back_to_the_page_it_was_posted_from(): void
    {
        $form = $this->publishedForm([
            'settings' => new FormSettingsData(success_message: 'Thanks for writing!'),
        ]);

        $this->withHeader('Referer', url('/contact'))
            ->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(url('/contact'))
            ->assertSessionHas('form_success', 'Thanks for writing!');

        $this->assertDatabaseCount('form_submissions', 1);
    }

    public function test_a_foreign_referer_is_not_followed_after_a_submission(): void
    {
        $form = $this->publishedForm();

        $this->withHeader('Referer', 'https://attacker.example/form')
            ->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('forms.show', $form->slug));
    }

    public function test_a_submission_without_a_same_origin_page_falls_back_to_the_site_root_when_the_page_is_disabled(): void
    {
        config()->set('form-builder.public.page_enabled', false);
        $form = $this->publishedForm();

        $this->withHeader('Referer', 'https://attacker.example/form')
            ->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(url('/'));
    }

    public function test_a_visitor_is_sent_back_to_the_session_page_when_the_browser_names_none(): void
    {
        $form = $this->publishedForm();

        // A full page load leaves its address in the session, while an Inertia
        // visit does not, which is why the Referer is read first.
        $this->get(route('login'));

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertRedirect(route('login'));
    }

    public function test_the_submit_endpoint_is_throttled_after_the_configured_attempts(): void
    {
        $form = $this->publishedForm();
        $maxAttempts = (int) config('form-builder.submission.throttle.max_attempts');

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $this->post(route('forms.submit', $form->slug), $this->answers())
                ->assertRedirect(route('forms.show', $form->slug));
        }

        $this->post(route('forms.submit', $form->slug), $this->answers())
            ->assertStatus(429);

        $this->assertDatabaseCount('form_submissions', $maxAttempts);
    }
}

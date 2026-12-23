<?php

namespace Bubmap\FormBuilder\Tests\Feature\Admin;

use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Tests\TestCase;
use Workbench\App\Models\User;

/**
 * The admin endpoints the package serves over the entries visitors filed.
 */
class FormSubmissionManagementTest extends TestCase
{
    /**
     * @param  array<int, string>  $permissions
     */
    private function admin(array $permissions = []): User
    {
        return User::factory()->withPermissions(...($permissions ?: [
            'view-any-form-submission',
            'view-form-submission',
        ]))->create();
    }

    /**
     * An entry answered against the form's own schema.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function submissionFor(Form $form, array $attributes = []): FormSubmission
    {
        return FormSubmission::factory()->for($form)->create($attributes + [
            'schema_snapshot' => $form->schema,
            'data' => [
                'name' => 'Gavin',
                'email' => 'gavin@example.com',
                'message' => 'Hello',
            ],
        ]);
    }

    public function test_admin_can_list_submissions_with_form_name_and_view_action(): void
    {
        $form = Form::factory()->create(['name' => 'Contact Us']);
        $submission = $this->submissionFor($form, [
            'email' => 'jane@example.com',
            'status' => SubmissionStatus::New,
        ]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.form-submissions.index', ['per_page' => 50]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'form_id',
                        'form_name',
                        'form_slug',
                        'status',
                        'email',
                        'created_at',
                        'updated_at',
                        'actions',
                    ],
                ],
                'meta',
            ])
            ->assertJsonPath('data.0.id', $submission->id)
            ->assertJsonPath('data.0.form_id', $form->id)
            ->assertJsonPath('data.0.form_name', 'Contact Us')
            ->assertJsonPath('data.0.form_slug', 'contact-us')
            ->assertJsonPath('data.0.status', 'new')
            ->assertJsonPath('data.0.email', 'jane@example.com')
            ->assertJsonPath('data.0.actions.0.key', 'view')
            ->assertJsonPath('data.0.actions.0.url', route('admin.form-submissions.show', $submission))
            ->assertJsonPath('data.0.actions.0.label', __('form-builder::form-builder.actions.view'));
    }

    public function test_submissions_are_listed_newest_first_by_default(): void
    {
        $form = Form::factory()->create();
        $older = $this->submissionFor($form);
        $newer = $this->submissionFor($form);

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.form-submissions.index', ['per_page' => 50]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_admin_can_search_submissions_by_email_ip_and_form(): void
    {
        $contact = Form::factory()->create(['name' => 'Contact Us']);
        $volunteer = Form::factory()->create(['name' => 'Volunteer Signup']);

        $first = $this->submissionFor($contact, [
            'email' => 'jane@example.com',
            'ip' => '203.0.113.10',
        ]);
        $second = $this->submissionFor($volunteer, [
            'email' => 'ops@example.org',
            'ip' => '198.51.100.22',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['keyword' => 'jane@'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->id);

        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['keyword' => '198.51.100'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);

        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['keyword' => 'volunteer'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);
    }

    public function test_keyword_with_a_comma_is_matched_as_text(): void
    {
        $form = Form::factory()->create();
        $submission = $this->submissionFor($form, [
            'email' => 'comma,team@example.com',
        ]);

        // The query builder splits filter values on commas, so the keyword
        // arrives as an array and must not reach the scope as one.
        $this->actingAs($this->admin())
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['keyword' => 'comma,team'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $submission->id);
    }

    public function test_keyword_wildcards_are_matched_literally(): void
    {
        $form = Form::factory()->create();
        $submission = $this->submissionFor($form, [
            'email' => 'jane_doe@example.com',
        ]);

        $admin = $this->admin();

        // An underscore is part of the address, not a single-character wildcard.
        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['keyword' => 'jane_doe'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $submission->id);

        // A percent sign is text, not a match-everything oracle.
        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['keyword' => '%'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_can_filter_submissions_by_form_and_status(): void
    {
        $contact = Form::factory()->create();
        $volunteer = Form::factory()->create();

        $new = $this->submissionFor($contact, ['status' => SubmissionStatus::New]);
        $read = $this->submissionFor($volunteer, ['status' => SubmissionStatus::Read]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['form_id' => $contact->id],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $new->id);

        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['status' => 'read'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $read->id);

        $this->actingAs($admin)
            ->getJson(route('admin.api.form-submissions.index', [
                'filter' => ['form_id' => $contact->id, 'status' => 'read'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_the_page_size_is_clamped_to_the_configured_bounds(): void
    {
        $this->submissionFor(Form::factory()->create());

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.form-submissions.index', ['per_page' => 500]))
            ->assertOk()
            ->assertJsonPath('meta.per_page', (int) config('form-builder.per_page.max'));

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.form-submissions.index'))
            ->assertOk()
            ->assertJsonPath('meta.per_page', (int) config('form-builder.per_page.default'));
    }

    public function test_admin_can_move_a_submission_along_its_review_queue(): void
    {
        $submission = $this->submissionFor(Form::factory()->create(), [
            'status' => SubmissionStatus::New,
        ]);

        $admin = $this->admin([
            'view-any-form-submission',
            'view-form-submission',
            'update-form-submission',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.api.form-submissions.update', $submission), [
                'status' => SubmissionStatus::Read->value,
            ])
            ->assertRedirect(route('admin.form-submissions.show', $submission))
            ->assertSessionHas('success', __('form-builder::form-builder.messages.submission_updated'));

        $this->assertSame(SubmissionStatus::Read, $submission->refresh()->status);
    }

    public function test_a_submission_only_accepts_a_known_status(): void
    {
        $submission = $this->submissionFor(Form::factory()->create(), [
            'status' => SubmissionStatus::New,
        ]);

        $admin = $this->admin(['update-form-submission']);

        $this->actingAs($admin)
            ->patch(route('admin.api.form-submissions.update', $submission), [
                'status' => 'maybe',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->patch(route('admin.api.form-submissions.update', $submission), [])
            ->assertSessionHasErrors('status');

        $this->assertSame(SubmissionStatus::New, $submission->refresh()->status);
    }

    public function test_changing_a_submission_status_requires_the_update_permission(): void
    {
        $submission = $this->submissionFor(Form::factory()->create(), [
            'status' => SubmissionStatus::New,
        ]);

        $user = $this->admin();

        $this->actingAs($user)
            ->patch(route('admin.api.form-submissions.update', $submission), [
                'status' => SubmissionStatus::Spam->value,
            ])
            ->assertForbidden();

        $this->assertSame(SubmissionStatus::New, $submission->refresh()->status);
    }

    public function test_guests_cannot_access_the_submission_admin_routes(): void
    {
        $submission = $this->submissionFor(Form::factory()->create());

        $this->patch(route('admin.api.form-submissions.update', $submission), [
            'status' => SubmissionStatus::Read->value,
        ])->assertRedirect(route('login'));

        $this->getJson(route('admin.api.form-submissions.index'))
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_access_the_submission_admin_routes(): void
    {
        $submission = $this->submissionFor(Form::factory()->create());
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('admin.api.form-submissions.update', $submission), [
                'status' => SubmissionStatus::Read->value,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson(route('admin.api.form-submissions.index'))
            ->assertForbidden();
    }
}

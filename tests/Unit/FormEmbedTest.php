<?php

namespace Bubmap\FormBuilder\Tests\Unit;

use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Support\FormEmbed;
use Bubmap\FormBuilder\Tests\TestCase;
use Workbench\App\Models\User;

/**
 * The payload a host page passes to Inertia when it embeds a form.
 */
class FormEmbedTest extends TestCase
{
    public function test_it_builds_the_payload_an_embedded_form_renders(): void
    {
        $form = Form::factory()->published()->create([
            'name' => 'Feedback',
            'slug' => 'feedback',
        ]);

        $embed = FormEmbed::for('feedback');

        $this->assertIsArray($embed);
        $this->assertSame([
            'id' => $form->id,
            'name' => 'Feedback',
            'slug' => 'feedback',
            'description' => $form->description,
            'status' => 'published',
            'schema' => $form->schema->toArray(),
            'settings' => [
                'require_login' => $form->settings->require_login,
                'submit_label' => $form->settings->submit_label,
                'success_message' => $form->settings->success_message,
                'turnstile' => $form->settings->turnstile,
            ],
        ], $embed['form']);
        $this->assertSame(route('forms.submit', 'feedback'), $embed['submitUrl']);
        $this->assertSame((string) config('form-builder.submission.honeypot_field'), $embed['honeypotField']);
        $this->assertSame((int) config('form-builder.schema.row_columns'), $embed['rowColumns']);
    }

    public function test_the_payload_tells_a_visitor_that_turnstile_is_required(): void
    {
        $form = Form::factory()->published()->create([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $embed = FormEmbed::payload($form);

        $this->assertTrue($embed['form']['settings']['turnstile']);
    }

    public function test_it_returns_null_for_a_form_that_is_not_accepting_answers(): void
    {
        $draft = Form::factory()->create();
        $closed = Form::factory()->published()->create([
            'name' => 'Closed',
            'closes_at' => now()->subDay(),
        ]);

        $this->assertNull(FormEmbed::for($draft->slug));
        $this->assertNull(FormEmbed::for($closed->slug));
        $this->assertNull(FormEmbed::for('no-such-form'));
    }

    public function test_it_hides_a_login_gated_form_from_guests_and_shows_it_to_signed_in_users(): void
    {
        $form = Form::factory()->published()->create([
            'settings' => new FormSettingsData(require_login: true),
        ]);

        $this->assertNull(FormEmbed::for($form->slug));

        $user = User::factory()->create();

        $this->actingAs($user);
        $this->assertIsArray(FormEmbed::for($form->slug));

        auth()->logout();
        $this->assertIsArray(FormEmbed::for($form->slug, $user));
    }

    public function test_the_embed_keeps_answering_while_the_standalone_page_is_disabled(): void
    {
        config()->set('form-builder.public.page_enabled', false);
        $form = Form::factory()->published()->create(['name' => 'Feedback']);

        $embed = FormEmbed::for($form->slug);

        $this->assertIsArray($embed);
        $this->assertSame(route('forms.submit', $form->slug), $embed['submitUrl']);
    }
}

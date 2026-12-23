<?php

namespace Bubmap\FormBuilder\Tests\Feature;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Enums\FormStatus;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Tests\TestCase;

class FormModelTest extends TestCase
{
    public function test_the_form_factory_stores_schema_and_settings_as_data_objects(): void
    {
        $form = Form::factory()->create();

        $this->assertInstanceOf(FormSchemaData::class, $form->schema);
        $this->assertSame(['name', 'email', 'message'], $form->schema->fieldKeys());
        $this->assertInstanceOf(FormSettingsData::class, $form->settings);
        $this->assertSame(FormStatus::Draft, $form->status);
        $this->assertNotSame('', $form->slug);
    }

    public function test_slugs_are_generated_from_the_name_and_stay_unique(): void
    {
        $first = Form::factory()->create(['name' => 'Contact Us']);
        $second = Form::factory()->create(['name' => 'Contact Us']);

        $this->assertSame('contact-us', $first->slug);
        $this->assertSame('contact-us-1', $second->slug);
    }

    public function test_an_edit_keeps_the_slug_and_only_a_rename_reslugs(): void
    {
        $first = Form::factory()->create(['name' => 'Contact Us']);
        $second = Form::factory()->create(['name' => 'Contact Us']);

        $this->assertSame('contact-us-1', $second->slug);

        // Deleting the first form frees "contact-us", but an edit that does
        // not rename the second must not move the URL it answers on.
        $first->delete();
        $second->update(['description' => 'Updated copy']);

        $this->assertSame('contact-us-1', $second->refresh()->slug);

        $second->update(['name' => 'Reach Us']);

        $this->assertSame('reach-us', $second->refresh()->slug);
    }

    public function test_a_form_only_accepts_submissions_while_published_and_inside_its_window(): void
    {
        $this->assertTrue(Form::factory()->published()->create()->isAcceptingSubmissions());
        $this->assertFalse(Form::factory()->create()->isAcceptingSubmissions());
        $this->assertFalse(Form::factory()->archived()->create()->isAcceptingSubmissions());

        $notYetOpen = Form::factory()->published()->create([
            'opens_at' => now()->addDay(),
        ]);

        $this->assertFalse($notYetOpen->isAcceptingSubmissions());

        $alreadyClosed = Form::factory()->published()->create([
            'closes_at' => now()->subDay(),
        ]);

        $this->assertFalse($alreadyClosed->isAcceptingSubmissions());

        $insideWindow = Form::factory()->published()->create([
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
        ]);

        $this->assertTrue($insideWindow->isAcceptingSubmissions());
    }

    public function test_the_notifying_state_turns_the_form_notification_on(): void
    {
        $form = Form::factory()->notifying(['ops@example.com', 'ops2@example.com'])->create();

        $this->assertTrue($form->settings->notification->enabled);
        $this->assertSame(['ops@example.com', 'ops2@example.com'], $form->settings->notification->recipients);
    }

    public function test_a_submission_casts_its_data_and_status_and_belongs_to_the_form(): void
    {
        $submission = FormSubmission::factory()->create([
            'data' => ['name' => 'Gavin', 'email' => 'gavin@example.com'],
        ]);

        $this->assertSame(['name' => 'Gavin', 'email' => 'gavin@example.com'], $submission->data);
        $this->assertSame(SubmissionStatus::New, $submission->status);
        $this->assertInstanceOf(Form::class, $submission->form);
        $this->assertSame($submission->form->id, $submission->form_id);
        $this->assertSame(1, $submission->form->submissions()->count());
    }

    public function test_a_submission_keeps_its_own_schema_snapshot_after_the_form_changes(): void
    {
        $form = Form::factory()->create();

        $submission = FormSubmission::factory()->for($form)->create([
            'schema_snapshot' => $form->schema,
            'data' => ['name' => 'Gavin', 'email' => 'gavin@example.com', 'message' => 'Hello'],
        ]);

        // The admin trims the form down to one field afterwards.
        $form->update([
            'schema' => FormSchemaData::from([
                'fields' => [
                    ['key' => 'name', 'type' => 'text', 'label' => 'Your name', 'required' => true],
                ],
            ]),
        ]);

        $submission->refresh();

        $this->assertInstanceOf(FormSchemaData::class, $submission->schema_snapshot);
        $this->assertSame(['name', 'email', 'message'], $submission->schema_snapshot->fieldKeys());
        $this->assertSame(['name'], $form->refresh()->schema->fieldKeys());
    }
}

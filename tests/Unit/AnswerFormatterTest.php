<?php

namespace Bubmap\FormBuilder\Tests\Unit;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Support\AnswerFormatter;
use Bubmap\FormBuilder\Tests\TestCase;

class AnswerFormatterTest extends TestCase
{
    /**
     * A submission carrying its own snapshot, without touching the database.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $data
     */
    private function submissionFor(array $fields, array $data): FormSubmission
    {
        return new FormSubmission([
            'data' => $data,
            'schema_snapshot' => FormSchemaData::from(['fields' => $fields]),
        ]);
    }

    public function test_rows_follow_the_snapshot_order_and_name_each_answer(): void
    {
        $submission = $this->submissionFor([
            ['key' => 'name', 'type' => 'text', 'label' => 'Your name', 'required' => true],
            [
                'key' => 'row_1',
                'type' => 'row',
                'label' => 'Row',
                'fields' => [
                    ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
                ],
            ],
        ], [
            'email' => 'jane@example.com',
            'name' => 'Jane',
        ]);

        $rows = (new AnswerFormatter)->rows($submission);

        $this->assertSame([
            ['key' => 'name', 'label' => 'Your name', 'value' => 'Jane'],
            ['key' => 'email', 'label' => 'Email', 'value' => 'jane@example.com'],
        ], $rows);
    }

    public function test_option_values_are_shown_with_the_labels_the_editor_gave_them(): void
    {
        $submission = $this->submissionFor([
            [
                'key' => 'topic',
                'type' => 'radio',
                'label' => 'Topic',
                'options' => [
                    ['value' => 'general', 'label' => 'General enquiry'],
                    ['value' => 'billing', 'label' => 'Billing'],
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
        ], [
            'topic' => 'billing',
            'topics' => ['clean', 'access'],
        ]);

        $rows = (new AnswerFormatter)->rows($submission);

        $this->assertSame('Billing', $rows[0]['value']);
        $this->assertSame('Cleanliness, Accessibility', $rows[1]['value']);
    }

    public function test_an_unrecognised_option_value_falls_back_to_what_was_stored(): void
    {
        $submission = $this->submissionFor([
            [
                'key' => 'topic',
                'type' => 'select',
                'label' => 'Topic',
                'options' => [
                    ['value' => 'general', 'label' => 'General enquiry'],
                ],
            ],
        ], ['topic' => 'removed-option']);

        $this->assertSame('removed-option', (new AnswerFormatter)->rows($submission)[0]['value']);
    }

    public function test_consent_reads_as_yes_when_ticked_and_blank_when_not(): void
    {
        $submission = $this->submissionFor([
            ['key' => 'present', 'type' => 'consent', 'label' => 'Present'],
            ['key' => 'future', 'type' => 'consent', 'label' => 'Future'],
        ], [
            'present' => '1',
            'future' => false,
        ]);

        $rows = (new AnswerFormatter)->rows($submission);

        $this->assertSame(__('form-builder::form-builder.answers.yes'), $rows[0]['value']);
        $this->assertSame('', $rows[1]['value']);
    }

    public function test_an_unanswered_field_is_kept_as_an_empty_row(): void
    {
        $submission = $this->submissionFor([
            ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
            ['key' => 'note', 'type' => 'textarea', 'label' => 'Note'],
            ['key' => 'topics', 'type' => 'checkboxes', 'label' => 'Topics', 'options' => []],
        ], [
            'name' => 'Jane',
            'topics' => [],
        ]);

        $rows = (new AnswerFormatter)->rows($submission);

        $this->assertCount(3, $rows);
        $this->assertSame(['key' => 'name', 'label' => 'Name', 'value' => 'Jane'], $rows[0]);
        $this->assertSame(['key' => 'note', 'label' => 'Note', 'value' => ''], $rows[1]);
        $this->assertSame(['key' => 'topics', 'label' => 'Topics', 'value' => ''], $rows[2]);
    }
}

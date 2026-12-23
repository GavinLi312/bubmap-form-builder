<?php

namespace Bubmap\FormBuilder\Tests\Unit;

use Bubmap\FormBuilder\Data\FieldOptionData;
use Bubmap\FormBuilder\Data\FormFieldData;
use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Data\NotificationSettingsData;
use Bubmap\FormBuilder\Enums\FieldType;
use Bubmap\FormBuilder\Tests\TestCase;

class FormSchemaDataTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function raw(): array
    {
        return [
            'version' => 1,
            'fields' => [
                [
                    'key' => 'name',
                    'type' => 'text',
                    'label' => 'Name',
                    'required' => true,
                    'placeholder' => 'Your name',
                ],
                [
                    'key' => 'topic',
                    'type' => 'select',
                    'label' => 'Topic',
                    'options' => [
                        ['value' => 'thanks', 'label' => 'Thanks'],
                        ['value' => 'bug', 'label' => 'Bug'],
                    ],
                ],
            ],
        ];
    }

    public function test_a_schema_parses_into_typed_fields_and_options(): void
    {
        $schema = FormSchemaData::from($this->raw());

        $this->assertCount(2, $schema->fields);

        $name = $schema->field('name');

        $this->assertInstanceOf(FormFieldData::class, $name);
        $this->assertSame(FieldType::Text, $name->type);
        $this->assertTrue($name->required);
        $this->assertSame('Your name', $name->placeholder);

        $topic = $schema->field('topic');

        $this->assertInstanceOf(FormFieldData::class, $topic);
        $this->assertSame(FieldType::Select, $topic->type);
        $this->assertCount(2, $topic->options);
        $this->assertInstanceOf(FieldOptionData::class, $topic->options[0]);
        $this->assertSame(['thanks', 'bug'], $topic->optionValues());
    }

    public function test_a_missing_key_reads_as_no_field(): void
    {
        $schema = FormSchemaData::from($this->raw());

        $this->assertNull($schema->field('missing'));
        $this->assertSame(['name', 'topic'], $schema->fieldKeys());
    }

    public function test_a_schema_serializes_back_to_the_wire_shape(): void
    {
        $array = FormSchemaData::from($this->raw())->toArray();

        $this->assertSame(1, $array['version']);
        $this->assertSame('text', $array['fields'][0]['type']);
        $this->assertSame('select', $array['fields'][1]['type']);
        $this->assertSame(
            [['value' => 'thanks', 'label' => 'Thanks'], ['value' => 'bug', 'label' => 'Bug']],
            $array['fields'][1]['options']
        );
    }

    public function test_settings_default_to_no_login_no_notification_and_a_plain_submit_label(): void
    {
        $settings = FormSettingsData::from([]);

        $this->assertFalse($settings->require_login);
        $this->assertFalse($settings->turnstile);
        $this->assertSame('Submit', $settings->submit_label);
        $this->assertNull($settings->success_message);
        $this->assertInstanceOf(NotificationSettingsData::class, $settings->notification);
        $this->assertFalse($settings->notification->enabled);
        $this->assertSame([], $settings->notification->recipients);
    }

    public function test_settings_round_trip_with_a_configured_notification(): void
    {
        $settings = FormSettingsData::from([
            'require_login' => true,
            'submit_label' => 'Send',
            'success_message' => 'Thanks!',
            'turnstile' => true,
            'notification' => [
                'enabled' => true,
                'recipients' => ['ops@example.com'],
            ],
        ]);

        $this->assertTrue($settings->require_login);
        $this->assertTrue($settings->turnstile);
        $this->assertTrue($settings->notification->enabled);
        $this->assertSame(['ops@example.com'], $settings->notification->recipients);

        $this->assertSame([
            'require_login' => true,
            'submit_label' => 'Send',
            'success_message' => 'Thanks!',
            'turnstile' => true,
            'notification' => [
                'enabled' => true,
                'recipients' => ['ops@example.com'],
            ],
        ], $settings->toArray());
    }

    public function test_a_row_parses_into_nested_fields_and_counts_them_as_leaves(): void
    {
        $schema = FormSchemaData::from([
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
            ],
        ]);

        $row = $schema->fields[0];

        $this->assertSame(FieldType::Row, $row->type);
        $this->assertTrue($row->type->isContainer());
        $this->assertCount(2, $row->fields);

        $first = $schema->field('first_name');

        $this->assertInstanceOf(FormFieldData::class, $first);
        $this->assertTrue($first->required);
        $this->assertSame(['first_name', 'last_name'], $schema->fieldKeys());
        $this->assertCount(2, $schema->leafFields());
    }

    public function test_a_row_round_trips_through_the_wire_shape(): void
    {
        $schema = FormSchemaData::from([
            'fields' => [
                [
                    'key' => 'row_1',
                    'type' => 'row',
                    'label' => 'Row',
                    'fields' => [
                        ['key' => 'first_name', 'type' => 'text', 'label' => 'First name'],
                        ['key' => 'topic', 'type' => 'select', 'label' => 'Topic', 'options' => [
                            ['value' => 'a', 'label' => 'A'],
                        ]],
                    ],
                ],
            ],
        ]);

        $array = $schema->toArray();

        $this->assertSame('row', $array['fields'][0]['type']);
        $this->assertSame('first_name', $array['fields'][0]['fields'][0]['key']);
        $this->assertSame($array, FormSchemaData::from($array)->toArray());
    }
}

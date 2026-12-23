<?php

namespace Bubmap\FormBuilder\Tests\Unit;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Schema\RuleCompiler;
use Bubmap\FormBuilder\Tests\TestCase;
use Illuminate\Validation\Rule;

class RuleCompilerTest extends TestCase
{
    /**
     * Compile a schema built from raw field definitions and stringify every
     * rule, so rule objects can be compared against the same objects' output.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<string, array<int, string>>
     */
    private function compiled(array $fields): array
    {
        $schema = FormSchemaData::from(['fields' => $fields]);

        $rules = (new RuleCompiler)->compile($schema);

        return array_map(
            fn (array $rules): array => array_map(fn (mixed $rule): string => (string) $rule, $rules),
            $rules
        );
    }

    public function test_a_required_text_field_gets_the_default_length_cap(): void
    {
        $rules = $this->compiled([
            ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
        ]);

        $this->assertSame(['required', 'string', 'max:255'], $rules['name']);
    }

    public function test_an_optional_text_field_is_nullable_and_honours_its_own_bounds(): void
    {
        $rules = $this->compiled([
            ['key' => 'nickname', 'type' => 'text', 'label' => 'Nickname', 'min' => 2, 'max' => 60],
        ]);

        $this->assertSame(['nullable', 'string', 'max:60', 'min:2'], $rules['nickname']);
    }

    public function test_a_textarea_field_gets_the_longer_default_cap(): void
    {
        $rules = $this->compiled([
            ['key' => 'message', 'type' => 'textarea', 'label' => 'Message', 'required' => true],
        ]);

        $this->assertSame(['required', 'string', 'max:5000'], $rules['message']);
    }

    public function test_an_email_field_is_a_bounded_string_that_has_to_be_an_email(): void
    {
        $rules = $this->compiled([
            ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
        ]);

        $this->assertSame(['required', 'string', 'email', 'max:255'], $rules['email']);
    }

    public function test_a_number_field_uses_min_and_max_as_value_bounds(): void
    {
        $rules = $this->compiled([
            ['key' => 'guests', 'type' => 'number', 'label' => 'Guests', 'min' => 1, 'max' => 10],
            ['key' => 'rating', 'type' => 'number', 'label' => 'Rating'],
        ]);

        $this->assertSame(['nullable', 'numeric', 'min:1', 'max:10'], $rules['guests']);
        $this->assertSame(['nullable', 'numeric'], $rules['rating']);
    }

    public function test_a_date_field_only_checks_a_date(): void
    {
        $rules = $this->compiled([
            ['key' => 'visit_date', 'type' => 'date', 'label' => 'Visit date'],
        ]);

        $this->assertSame(['nullable', 'date'], $rules['visit_date']);
    }

    public function test_a_single_choice_field_only_accepts_values_from_its_own_options(): void
    {
        $options = [
            ['value' => 'yes', 'label' => 'Yes'],
            ['value' => 'no', 'label' => 'No'],
        ];

        foreach (['select', 'radio'] as $type) {
            $rules = $this->compiled([
                ['key' => 'attended', 'type' => $type, 'label' => 'Attended', 'required' => true, 'options' => $options],
            ]);

            $this->assertSame(
                ['required', 'string', (string) Rule::in(['yes', 'no'])],
                $rules['attended'],
                "The {$type} field did not compile its option list."
            );
        }
    }

    public function test_a_multiple_choice_field_validates_each_selected_option(): void
    {
        $rules = $this->compiled([
            [
                'key' => 'topics',
                'type' => 'checkboxes',
                'label' => 'Topics',
                'required' => true,
                'options' => [
                    ['value' => 'a', 'label' => 'A'],
                    ['value' => 'b', 'label' => 'B'],
                ],
            ],
        ]);

        $this->assertSame(['required', 'array'], $rules['topics']);
        $this->assertSame([(string) Rule::in(['a', 'b'])], $rules['topics.*']);
    }

    public function test_a_required_consent_field_is_only_checked_as_accepted(): void
    {
        $rules = $this->compiled([
            ['key' => 'consent', 'type' => 'consent', 'label' => 'I agree', 'required' => true],
        ]);

        $this->assertSame(['accepted'], $rules['consent']);
    }

    public function test_an_optional_consent_field_may_be_left_empty_but_not_filled_with_text(): void
    {
        $rules = $this->compiled([
            ['key' => 'newsletter', 'type' => 'consent', 'label' => 'Newsletter'],
        ]);

        $this->assertSame(['nullable', 'boolean'], $rules['newsletter']);
    }

    public function test_the_schema_shortcut_compiles_to_the_same_rules(): void
    {
        $schema = FormSchemaData::from([
            'fields' => [
                ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
                ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
            ],
        ]);

        $compiled = (new RuleCompiler)->compile($schema);

        $this->assertEquals($compiled, $schema->rules());
    }

    public function test_the_compiled_rules_actually_validate_a_payload(): void
    {
        $schema = FormSchemaData::from([
            'fields' => [
                ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
                ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
                ['key' => 'topics', 'type' => 'checkboxes', 'label' => 'Topics', 'required' => true, 'options' => [
                    ['value' => 'a', 'label' => 'A'],
                    ['value' => 'b', 'label' => 'B'],
                ]],
                ['key' => 'consent', 'type' => 'consent', 'label' => 'I agree', 'required' => true],
            ],
        ]);

        $validator = validator([
            'name' => 'Gavin',
            'email' => 'gavin@example.com',
            'topics' => ['a', 'b'],
            'consent' => 'yes',
        ], $schema->rules());

        $this->assertFalse($validator->fails());

        $invalid = validator([
            'name' => '',
            'email' => 'not-an-email',
            'topics' => ['a', 'z'],
            'consent' => 'no',
        ], $schema->rules());

        $this->assertTrue($invalid->fails());
        $this->assertEqualsCanonicalizing(
            ['name', 'email', 'topics.1', 'consent'],
            array_keys($invalid->errors()->toArray())
        );
    }

    public function test_a_row_compiles_the_fields_it_lays_out_under_their_own_keys(): void
    {
        $rules = $this->compiled([
            [
                'key' => 'row_1',
                'type' => 'row',
                'label' => 'Row',
                'fields' => [
                    ['key' => 'first_name', 'type' => 'text', 'label' => 'First name', 'required' => true, 'max' => 60],
                    ['key' => 'contact_email', 'type' => 'email', 'label' => 'Email'],
                ],
            ],
        ]);

        $this->assertSame(['first_name', 'contact_email'], array_keys($rules));
        $this->assertSame(['required', 'string', 'max:60'], $rules['first_name']);
        $this->assertSame(['nullable', 'string', 'email', 'max:255'], $rules['contact_email']);
    }

    public function test_a_choice_field_inside_a_row_compiles_its_option_rules(): void
    {
        $rules = $this->compiled([
            [
                'key' => 'row_1',
                'type' => 'row',
                'label' => 'Row',
                'fields' => [
                    [
                        'key' => 'topics',
                        'type' => 'checkboxes',
                        'label' => 'Topics',
                        'required' => true,
                        'options' => [
                            ['value' => 'a', 'label' => 'A'],
                            ['value' => 'b', 'label' => 'B'],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame(['required', 'array'], $rules['topics']);
        $this->assertSame([(string) Rule::in(['a', 'b'])], $rules['topics.*']);
    }
}

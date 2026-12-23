<?php

namespace Bubmap\FormBuilder\Schema;

use Bubmap\FormBuilder\Data\FormFieldData;
use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Enums\FieldType;
use Illuminate\Validation\Rule;

/**
 * Turns a form schema into the validation rules one submission is checked with.
 *
 * The schema is admin-authored data, so only the rules built here can ever
 * reach the validator: a field cannot name an arbitrary rule, and an unknown
 * type never gets past the FieldType enum in the first place.
 */
class RuleCompiler
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function compile(FormSchemaData $schema): array
    {
        $rules = [];

        foreach ($schema->fields as $field) {
            $rules += $this->compileField($field);
        }

        return $rules;
    }

    /**
     * Rules for one field and, when it is a row, the fields it lays out.
     *
     * A row is layout only: its children are answered under their own keys at
     * the top level of the submission, so it contributes no rule of its own.
     *
     * @return array<string, array<int, mixed>>
     */
    private function compileField(FormFieldData $field): array
    {
        if ($field->type->isContainer()) {
            $rules = [];

            foreach ($field->fields as $child) {
                $rules += $this->compileField($child);
            }

            return $rules;
        }

        $rules = [$field->key => $this->rulesFor($field)];

        // A multiple-choice answer is a list, so its option check belongs
        // to every element rather than to the list itself.
        if ($field->type->isMultiple()) {
            $rules[$field->key.'.*'] = [Rule::in($field->optionValues())];
        }

        return $rules;
    }

    /**
     * @return array<int, mixed>
     */
    private function rulesFor(FormFieldData $field): array
    {
        // `accepted` only passes when the box is ticked, so a required consent
        // field needs no presence rule in front of it; an optional one is just
        // a boolean that may be left empty.
        if ($field->type === FieldType::Consent) {
            return $field->required ? ['accepted'] : ['nullable', 'boolean'];
        }

        $rules = $field->required ? ['required'] : ['nullable'];

        foreach ($field->type->baseRules() as $rule) {
            $rules[] = $rule;
        }

        if ($field->type->usesOptions() && ! $field->type->isMultiple()) {
            $rules[] = Rule::in($field->optionValues());
        }

        foreach ($this->bounds($field) as $rule) {
            $rules[] = $rule;
        }

        return $rules;
    }

    /**
     * Length bounds for text-like fields, value bounds for a number.
     *
     * `max` and `min` are required by Laravel's `numeric` and `string` rules
     * to mean different things, which is why they are read from the field
     * rather than passed through untouched.
     *
     * @return array<int, string>
     */
    private function bounds(FormFieldData $field): array
    {
        $rules = [];

        if ($field->type === FieldType::Number) {
            if ($field->min !== null) {
                $rules[] = 'min:'.$field->min;
            }

            if ($field->max !== null) {
                $rules[] = 'max:'.$field->max;
            }

            return $rules;
        }

        $defaultMax = match ($field->type) {
            FieldType::Text, FieldType::Email => $this->limit('text'),
            FieldType::Textarea => $this->limit('textarea'),
            default => null,
        };

        if ($defaultMax !== null || $field->max !== null) {
            $rules[] = 'max:'.($field->max ?? $defaultMax);
        }

        if ($field->min !== null) {
            $rules[] = 'min:'.$field->min;
        }

        return $rules;
    }

    private function limit(string $key): int
    {
        return (int) config('form-builder.submission.limits.'.$key);
    }
}

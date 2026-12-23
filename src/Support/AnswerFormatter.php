<?php

namespace Bubmap\FormBuilder\Support;

use Bubmap\FormBuilder\Data\FieldOptionData;
use Bubmap\FormBuilder\Data\FormFieldData;
use Bubmap\FormBuilder\Enums\FieldType;
use Bubmap\FormBuilder\Models\FormSubmission;

/**
 * Turns a submission's stored answers into readable label/value rows.
 *
 * The labels and option lists come from the submission's own schema snapshot,
 * so an entry keeps reading the way the visitor answered it even after the
 * form is edited, reordered or trimmed. The notification mail and the admin
 * entry page share this formatter so they never disagree about an answer.
 */
class AnswerFormatter
{
    /**
     * @return array<int, array{key: string, label: string, value: string}>
     */
    public function rows(FormSubmission $submission): array
    {
        $data = $submission->data;

        $rows = [];

        foreach ($submission->schema_snapshot->leafFields() as $field) {
            $rows[] = [
                'key' => $field->key,
                'label' => $field->label,
                'value' => $this->format($field, $data[$field->key] ?? null),
            ];
        }

        return $rows;
    }

    public function format(FormFieldData $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        if ($field->type === FieldType::Consent) {
            return (bool) $value
                ? __('form-builder::form-builder.answers.yes')
                : '';
        }

        if (is_array($value)) {
            $parts = [];

            foreach ($value as $item) {
                $formatted = $this->formatScalar($field, $item);

                if ($formatted !== '') {
                    $parts[] = $formatted;
                }
            }

            return implode(', ', $parts);
        }

        return $this->formatScalar($field, $value);
    }

    private function formatScalar(FormFieldData $field, mixed $value): string
    {
        if ($value === null || $value === '' || ! is_scalar($value)) {
            return '';
        }

        $raw = (string) $value;

        if ($field->type->usesOptions()) {
            foreach ($field->options as $option) {
                /** @var FieldOptionData $option */
                if ($option->value === $raw) {
                    return $option->label;
                }
            }
        }

        return $raw;
    }
}

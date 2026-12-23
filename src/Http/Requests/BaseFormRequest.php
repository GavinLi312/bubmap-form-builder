<?php

namespace Bubmap\FormBuilder\Http\Requests;

use Bubmap\FormBuilder\Enums\FieldType;
use Bubmap\FormBuilder\Enums\FormStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What a form's admin payload must carry, whichever verb sent it.
 *
 * Only the shape of the schema is checked here: every field is an object with
 * a key, a type and a label, and its options are pairs of value and label.
 * What the schema compiles into for a submission is a different question,
 * answered by the rule compiler. Domain invariants (a choice field needs
 * options, a published form needs fields) live in the service.
 */
abstract class BaseFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(
            [
                'name' => [
                    'required',
                    'string',
                    'max:191',
                ],
                'description' => [
                    'nullable',
                    'string',
                    'max:65535',
                ],
                'status' => [
                    'required',
                    Rule::enum(FormStatus::class),
                ],
                'opens_at' => [
                    'nullable',
                    'date',
                ],
                'closes_at' => [
                    'nullable',
                    'date',
                ],
                'schema' => [
                    'required',
                    'array',
                ],
                'schema.version' => [
                    'sometimes',
                    'integer',
                    'min:1',
                ],
                'schema.fields' => [
                    'present',
                    'array',
                    'max:'.(int) config('form-builder.schema.max_fields'),
                ],
                // How many fields one row may lay out is checked by the service,
                // together with the other invariants the schema has to keep.
                'schema.fields.*.fields' => [
                    'sometimes',
                    'array',
                ],
                'settings' => [
                    'required',
                    'array',
                ],
                'settings.require_login' => [
                    'sometimes',
                    'boolean',
                ],
                'settings.submit_label' => [
                    'required',
                    'string',
                    'max:64',
                ],
                'settings.success_message' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
                'settings.turnstile' => [
                    'sometimes',
                    'boolean',
                ],
                'settings.notification' => [
                    'required',
                    'array',
                ],
                'settings.notification.enabled' => [
                    'sometimes',
                    'boolean',
                ],
                'settings.notification.recipients' => [
                    'sometimes',
                    'array',
                    'max:'.(int) config('form-builder.notifications.max_recipients'),
                ],
                'settings.notification.recipients.*' => [
                    'required',
                    'string',
                    'email',
                ],
            ],
            $this->fieldRules('schema.fields.*', inRow: false),
            $this->fieldRules('schema.fields.*.fields.*', inRow: true),
        );
    }

    /**
     * Shape rules for one level of fields.
     *
     * The schema's top-level list and the children a row lays out accept the
     * same document shape; the one difference is that a row may not sit
     * inside another row.
     *
     * @return array<string, array<int, mixed>>
     */
    private function fieldRules(string $path, bool $inRow): array
    {
        return [
            // The key is the column a submission's data is stored under, so it
            // is a lower-snake identifier and no two fields may share one.
            $path.'.key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z][a-z0-9_]*$/',
                'distinct',
            ],
            $path.'.type' => [
                'required',
                $inRow
                    ? Rule::enum(FieldType::class)->except([FieldType::Row])
                    : Rule::enum(FieldType::class),
            ],
            $path.'.label' => [
                'required',
                'string',
                'max:191',
            ],
            $path.'.required' => [
                'sometimes',
                'boolean',
            ],
            $path.'.placeholder' => [
                'nullable',
                'string',
                'max:191',
            ],
            $path.'.help' => [
                'nullable',
                'string',
                'max:500',
            ],
            $path.'.min' => [
                'nullable',
                'integer',
            ],
            $path.'.max' => [
                'nullable',
                'integer',
            ],
            $path.'.options' => [
                'sometimes',
                'array',
                'max:'.(int) config('form-builder.schema.max_options'),
            ],
            $path.'.options.*.value' => [
                'required',
                'string',
                'max:191',
            ],
            $path.'.options.*.label' => [
                'required',
                'string',
                'max:191',
            ],
        ];
    }
}

<?php

namespace Bubmap\FormBuilder\Services;

use Bubmap\FormBuilder\Concerns\ResolvesPerPage;
use Bubmap\FormBuilder\Data\FormFieldData;
use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Enums\FormStatus;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\QueryBuilder\Filters\KeywordFilter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The admin side of a form: the grid that finds one and the write that saves it.
 *
 * The schema is admin data, so the invariants that make a saved document
 * answerable are checked here rather than in the request: a choice field needs
 * its options, a range runs low to high, and a form only goes out published
 * with something on it.
 */
class FormService
{
    use ResolvesPerPage;

    public function search(Builder $query): LengthAwarePaginator
    {
        return QueryBuilder::for($query->withCount('submissions'))
            ->allowedFilters([
                AllowedFilter::custom('keyword', new KeywordFilter),
                AllowedFilter::exact('status'),
            ])
            ->allowedSorts(['id', 'name', 'status', 'created_at', 'updated_at'])
            ->defaultSort('-id')
            ->paginate($this->resolvePerPage());
    }

    /**
     * Create or update a form from the admin payload.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(?Form $form, array $data): Form
    {
        $schema = FormSchemaData::from($data['schema'] ?? []);
        $settings = FormSettingsData::from($data['settings'] ?? []);
        $status = $data['status'] instanceof FormStatus
            ? $data['status']
            : FormStatus::from((string) $data['status']);

        $this->guardSchema($schema, $status);

        $opensAt = $this->parseDate(data_get($data, 'opens_at'));
        $closesAt = $this->parseDate(data_get($data, 'closes_at'));

        if ($opensAt !== null && $closesAt !== null && $closesAt->lt($opensAt)) {
            throw ValidationException::withMessages([
                'closes_at' => __('form-builder::form-builder.messages.closes_before_opens'),
            ]);
        }

        // The same address entered twice is one recipient, not two copies of
        // the same notification.
        $settings->notification->recipients = array_values(array_unique($settings->notification->recipients));

        // A form that asks for verification but has no keys to check against
        // would refuse every visitor at the submit endpoint, so the editor is
        // told before the form goes out instead.
        if ($settings->turnstile && ! $this->turnstileConfigured()) {
            throw ValidationException::withMessages([
                'settings.turnstile' => __('form-builder::form-builder.messages.turnstile_not_configured'),
            ]);
        }

        $form ??= new Form;

        $form->fill([
            'name' => (string) $data['name'],
            'description' => data_get($data, 'description') ?: null,
            'status' => $status,
            'schema' => $schema,
            'settings' => $settings,
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'updated_by' => Auth::id(),
        ]);

        if (! $form->exists) {
            $form->created_by = Auth::id();
        }

        $form->save();

        return $form;
    }

    public function delete(Form $form): void
    {
        $form->delete();
    }

    /**
     * Keep a saved schema answerable.
     *
     * @throws ValidationException
     */
    private function guardSchema(FormSchemaData $schema, FormStatus $status): void
    {
        if ($status === FormStatus::Published && $schema->leafFields() === []) {
            throw ValidationException::withMessages([
                'schema.fields' => __('form-builder::form-builder.messages.publish_requires_fields'),
            ]);
        }

        /** @var array<string, string> $seen */
        $seen = [];

        foreach ($schema->fields as $index => $field) {
            $this->guardField($field, 'schema.fields.'.$index, $seen);
        }
    }

    /**
     * Check one field and, when it is a row, the fields it lays out.
     *
     * @param  array<string, string>  $seen  Every key already taken, mapped to the path it sits at.
     *
     * @throws ValidationException
     */
    private function guardField(FormFieldData $field, string $path, array &$seen): void
    {
        // A key names one answer in a submission, so it has to be unique
        // across the whole document, not only within its own list.
        if (isset($seen[$field->key])) {
            throw ValidationException::withMessages([
                $path.'.key' => __('form-builder::form-builder.messages.duplicate_key', ['key' => $field->key]),
            ]);
        }

        $seen[$field->key] = $path;

        if ($field->type->isContainer()) {
            $this->guardRow($field, $path, $seen);

            return;
        }

        if ($field->fields !== []) {
            throw ValidationException::withMessages([
                $path.'.fields' => __('form-builder::form-builder.messages.fields_only_on_row'),
            ]);
        }

        $this->guardOptions($field, $path);
        $this->guardBounds($field, $path);
    }

    /**
     * A row holds at least one field and no more than fits on its line.
     *
     * @param  array<string, string>  $seen
     *
     * @throws ValidationException
     */
    private function guardRow(FormFieldData $field, string $path, array &$seen): void
    {
        if ($field->fields === []) {
            throw ValidationException::withMessages([
                $path.'.fields' => __('form-builder::form-builder.messages.row_requires_fields'),
            ]);
        }

        $limit = (int) config('form-builder.schema.row_columns');

        if (count($field->fields) > $limit) {
            throw ValidationException::withMessages([
                $path.'.fields' => __('form-builder::form-builder.messages.row_too_many_fields', ['max' => $limit]),
            ]);
        }

        foreach ($field->fields as $index => $child) {
            $this->guardField($child, $path.'.fields.'.$index, $seen);
        }
    }

    private function guardOptions(FormFieldData $field, string $path): void
    {
        if (! $field->type->usesOptions()) {
            return;
        }

        if ($field->options === []) {
            throw ValidationException::withMessages([
                $path.'.options' => __('form-builder::form-builder.messages.required_options', ['field' => $field->label]),
            ]);
        }

        // Two options with one value cannot be told apart in the data,
        // so the second is an editing mistake rather than a choice.
        if (count(array_unique($field->optionValues())) !== count($field->options)) {
            throw ValidationException::withMessages([
                $path.'.options' => __('form-builder::form-builder.messages.duplicate_option', ['field' => $field->label]),
            ]);
        }
    }

    private function guardBounds(FormFieldData $field, string $path): void
    {
        if ($field->min !== null && $field->max !== null && $field->min > $field->max) {
            throw ValidationException::withMessages([
                $path.'.max' => __('form-builder::form-builder.messages.bounds', ['field' => $field->label]),
            ]);
        }
    }

    private function turnstileConfigured(): bool
    {
        return filled(config('services.turnstile.key')) && filled(config('services.turnstile.secret'));
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        return Carbon::parse((string) $value);
    }
}

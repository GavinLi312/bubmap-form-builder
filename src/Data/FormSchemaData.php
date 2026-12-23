<?php

namespace Bubmap\FormBuilder\Data;

use Bubmap\FormBuilder\Schema\RuleCompiler;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The fields of one form, in the order they are rendered and validated.
 *
 * `version` is the document's own version, not the form's, so a future schema
 * change can be detected and migrated without looking at the app release.
 */
class FormSchemaData extends Data
{
    /**
     * @param  array<int, FormFieldData>  $fields
     */
    public function __construct(
        #[DataCollectionOf(FormFieldData::class)]
        public array $fields = [],
        public int $version = 1,
    ) {}

    /**
     * A field that collects an answer, looking inside rows as well.
     */
    public function field(string $key): ?FormFieldData
    {
        foreach ($this->leafFields() as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Every field that collects an answer, in render order, rows expanded.
     *
     * @return array<int, FormFieldData>
     */
    public function leafFields(): array
    {
        $fields = [];

        foreach ($this->fields as $field) {
            foreach ($field->leaves() as $leaf) {
                $fields[] = $leaf;
            }
        }

        return $fields;
    }

    /**
     * The keys a submission stores answers under, in render order.
     *
     * @return array<int, string>
     */
    public function fieldKeys(): array
    {
        return array_map(
            fn (FormFieldData $field): string => $field->key,
            $this->leafFields()
        );
    }

    /**
     * Validation rules for one submission against this schema.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return app(RuleCompiler::class)->compile($this);
    }
}

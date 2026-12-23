<?php

namespace Bubmap\FormBuilder\Data;

use Bubmap\FormBuilder\Enums\FieldType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * One field as an admin defines it and as a submission is checked against.
 *
 * `key` is the name stored in a submission's data. It is generated from the
 * label when the field is created and must not change afterwards, because
 * every entry filed before the change refers to the field by this key.
 *
 * `min` and `max` bound string length on text-like fields and the numeric
 * value on a number field; a type that takes neither ignores them.
 *
 * A `row` is a layout container: it carries no answer of its own, and its
 * `fields` are the ones that do. Its `key` and `label` are still filled so the
 * document keeps one shape at every level, but they never reach a submission.
 */
class FormFieldData extends Data
{
    /**
     * @param  array<int, FieldOptionData>  $options
     * @param  array<int, FormFieldData>  $fields
     */
    public function __construct(
        public string $key,
        public FieldType $type,
        public string $label,
        public bool $required = false,
        public ?string $placeholder = null,
        public ?string $help = null,
        #[DataCollectionOf(FieldOptionData::class)]
        public array $options = [],
        public ?int $min = null,
        public ?int $max = null,
        #[DataCollectionOf(FormFieldData::class)]
        public array $fields = [],
    ) {}

    /**
     * The fields that collect an answer, in render order.
     *
     * A row expands to the fields it lays out; every other type is itself.
     *
     * @return array<int, FormFieldData>
     */
    public function leaves(): array
    {
        if (! $this->type->isContainer()) {
            return [$this];
        }

        $leaves = [];

        foreach ($this->fields as $field) {
            foreach ($field->leaves() as $leaf) {
                $leaves[] = $leaf;
            }
        }

        return $leaves;
    }

    /**
     * The values a choice field will accept, in the order the editor listed them.
     *
     * @return array<int, string>
     */
    public function optionValues(): array
    {
        return array_map(
            fn (FieldOptionData $option): string => $option->value,
            $this->options
        );
    }
}

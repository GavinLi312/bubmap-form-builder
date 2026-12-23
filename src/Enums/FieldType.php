<?php

namespace Bubmap\FormBuilder\Enums;

/**
 * Every kind of field the builder can render and the rule compiler accepts.
 *
 * The value is the wire name: it is what `forms.schema` stores and what the
 * frontend field registry keys on, so renaming a case is a breaking change.
 */
enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Email = 'email';
    case Number = 'number';
    case Select = 'select';
    case Radio = 'radio';
    case Checkboxes = 'checkboxes';
    case Consent = 'consent';
    case Date = 'date';
    case Row = 'row';

    public function label(): string
    {
        return __('form-builder::form-builder.fields.'.$this->value);
    }

    /**
     * The types a field may be picked as, for the admin field editor.
     *
     * A row is a layout container rather than an answer, so it is added from
     * its own button and is never offered in the type list.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            array_values(array_filter(self::cases(), fn (self $type): bool => ! $type->isContainer()))
        );
    }

    /**
     * Whether the type lays other fields out instead of collecting an answer.
     */
    public function isContainer(): bool
    {
        return $this === self::Row;
    }

    /**
     * Whether the field's answers come from its own option list.
     */
    public function usesOptions(): bool
    {
        return in_array($this, [self::Select, self::Radio, self::Checkboxes], true);
    }

    /**
     * Whether the answer is a list of option values rather than one value.
     */
    public function isMultiple(): bool
    {
        return $this === self::Checkboxes;
    }

    /**
     * Type rules that hold for every value of the type, without presence.
     *
     * @return array<int, string>
     */
    public function baseRules(): array
    {
        return match ($this) {
            self::Text, self::Textarea, self::Select, self::Radio => ['string'],
            self::Email => ['string', 'email'],
            self::Number => ['numeric'],
            self::Date => ['date'],
            self::Checkboxes => ['array'],
            // Consent is also compiled on its own in RuleCompiler, which is
            // where the optional form of the checkbox is decided.
            self::Consent => ['accepted'],
            // A row collects nothing of its own: RuleCompiler compiles the
            // fields it lays out rather than the row's key.
            self::Row => ['array'],
        };
    }
}

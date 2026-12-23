<?php

namespace Bubmap\FormBuilder\Enums;

/**
 * The lifecycle of a form as an editor moves it.
 *
 * Only Published forms answer their public URL and accept submissions; Draft
 * and Archived both stay invisible to visitors.
 */
enum FormStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return __('form-builder::form-builder.form_status.'.$this->value);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases()
        );
    }
}

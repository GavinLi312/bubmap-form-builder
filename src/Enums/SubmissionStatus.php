<?php

namespace Bubmap\FormBuilder\Enums;

/**
 * Where an editor put one submission in the review queue.
 *
 * A submission arrives New and an editor moves it on; nothing here changes
 * what the visitor was shown.
 */
enum SubmissionStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Archived = 'archived';
    case Spam = 'spam';

    public function label(): string
    {
        return __('form-builder::form-builder.submission_status.'.$this->value);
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

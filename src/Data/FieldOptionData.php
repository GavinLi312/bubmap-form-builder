<?php

namespace Bubmap\FormBuilder\Data;

use Spatie\LaravelData\Data;

/**
 * One answer an editor can pick from a choice field.
 *
 * `value` is what gets stored and what conditions would match on; `label` is
 * only what the visitor reads. Labels are plain text the admin types, not
 * translation keys: a form is content, not code.
 */
class FieldOptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}

<?php

namespace Bubmap\FormBuilder\Data;

use Spatie\LaravelData\Data;

/**
 * Everything about a form that is behaviour rather than fields.
 *
 * These answers are written by the same admin form that edits the schema, so
 * they live in their own JSON column: the submission endpoint reads settings
 * without ever parsing the field list.
 */
class FormSettingsData extends Data
{
    public function __construct(
        public bool $require_login = false,
        public string $submit_label = 'Submit',
        public ?string $success_message = null,
        // Opt-in per form: a form that is not being spammed does not have to
        // make every visitor wait for a Turnstile round trip.
        public bool $turnstile = false,
        public NotificationSettingsData $notification = new NotificationSettingsData,
    ) {}
}

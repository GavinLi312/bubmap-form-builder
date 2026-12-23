<?php

namespace Bubmap\FormBuilder\Data;

use Spatie\LaravelData\Data;

/**
 * Who is told about a new submission, and whether anyone is told at all.
 *
 * The switch is per form so a form that nobody watches does not have to send
 * mail, and the recipient list lives on the form rather than in the host's
 * config because different forms usually go to different people.
 */
class NotificationSettingsData extends Data
{
    /**
     * @param  array<int, string>  $recipients
     */
    public function __construct(
        public bool $enabled = false,
        public array $recipients = [],
    ) {}
}

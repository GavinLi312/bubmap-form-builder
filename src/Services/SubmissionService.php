<?php

namespace Bubmap\FormBuilder\Services;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Enums\FieldType;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Mail\SubmissionReceived;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Schema\RuleCompiler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Accepts one visitor answer against a form's saved schema.
 *
 * The answer is checked with the rules the schema compiles to, stored under
 * the field keys in render order together with a snapshot of the schema it was
 * answered against, and then the form's recipients are notified. A mail outage
 * is reported but never fails the visitor's submission: the row is already
 * saved and showing an error would invite a duplicate.
 */
class SubmissionService
{
    /**
     * The field Cloudflare's Turnstile widget submits its token under.
     */
    public const TURNSTILE_FIELD = 'cf-turnstile-response';

    public function __construct(
        protected RuleCompiler $rules,
        protected TurnstileVerifier $turnstile,
    ) {}

    /**
     * The form a public URL answers for, or a 404 when it is not open.
     */
    public function accepting(string $slug): Form
    {
        $form = Form::query()->where('slug', $slug)->first();

        abort_if($form === null || ! $form->isAcceptingSubmissions(), 404);

        return $form;
    }

    /**
     * @throws ValidationException
     */
    public function submit(Form $form, Request $request): FormSubmission
    {
        $honeypot = (string) config('form-builder.submission.honeypot_field');

        // A bot fills every input it finds, including one a person cannot see.
        // The refusal is reported under the trap's own name so the renderer
        // has something to show without telling the bot which field caught it.
        if (filled($request->input($honeypot))) {
            throw ValidationException::withMessages([
                $honeypot => __('form-builder::form-builder.messages.rejected'),
            ]);
        }

        // A form that asks for human verification is refused before its
        // answers are looked at: a token has to be solved and still valid.
        if ($form->settings->turnstile && ! $this->turnstile->verify(
            $request->input(self::TURNSTILE_FIELD),
            $request->ip(),
        )) {
            throw ValidationException::withMessages([
                self::TURNSTILE_FIELD => __('form-builder::form-builder.messages.turnstile_failed'),
            ]);
        }

        $validated = Validator::make($request->all(), $this->rules->compile($form->schema))->validate();

        /** @var array<string, mixed> $answers */
        $answers = [];

        // Store the answers in render order so the snapshot and the data read
        // the same way; a field the visitor left out stays out of the data.
        foreach ($form->schema->leafFields() as $field) {
            if (array_key_exists($field->key, $validated)) {
                $answers[$field->key] = $validated[$field->key];
            }
        }

        $user = $request->user();
        $userAgent = $request->userAgent();

        $submission = $form->submissions()->create([
            'data' => $answers,
            'schema_snapshot' => $form->schema,
            'status' => SubmissionStatus::New,
            'user_id' => $user === null ? null : (int) $user->getAuthIdentifier(),
            'email' => $this->replyEmail($form->schema, $answers),
            'ip' => $request->ip(),
            'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 512, ''),
        ]);

        $this->notify($form, $submission);

        return $submission;
    }

    /**
     * The address the team would reply to: the first email field the visitor
     * filled in, in render order.
     *
     * @param  array<string, mixed>  $answers
     */
    private function replyEmail(FormSchemaData $schema, array $answers): ?string
    {
        foreach ($schema->leafFields() as $field) {
            if ($field->type !== FieldType::Email) {
                continue;
            }

            $value = $answers[$field->key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    private function notify(Form $form, FormSubmission $submission): void
    {
        $notification = $form->settings->notification;

        if (! $notification->enabled) {
            return;
        }

        $recipients = array_values(array_filter(
            $notification->recipients,
            static fn (string $recipient): bool => trim($recipient) !== '',
        ));

        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send(new SubmissionReceived($form, $submission));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}

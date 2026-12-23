<?php

namespace Bubmap\FormBuilder\Support;

use Bubmap\FormBuilder\Models\Form;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * A form lifted out of its own page so a host page can embed it.
 *
 * The standalone form page is a development convenience; a live site embeds a
 * form inside one of its own pages instead. A page controller calls `for()`
 * with the form's slug and hands the returned payload to Inertia, where the
 * EmbeddedForm component draws it and posts to the same submit endpoint the
 * standalone page uses.
 */
class FormEmbed
{
    /**
     * The embed payload for a form a visitor may answer right now, or null
     * when the slug names nothing open.
     *
     * A draft, archived, not-yet-open or closed form returns null rather than
     * throwing: the host page decides whether a missing embed hides its
     * section or 404s. A form that asks for an account is likewise refused
     * to a guest, the same way the standalone page sends them to login:
     * showing the fields would only discard the answers on submit. The signed
     * in user is read from the current session unless one is given.
     *
     * @return array{form: array<string, mixed>, submitUrl: string, honeypotField: string, rowColumns: int}|null
     */
    public static function for(string $slug, ?Authenticatable $user = null): ?array
    {
        $form = Form::query()->where('slug', $slug)->first();

        if ($form === null || ! $form->isAcceptingSubmissions()) {
            return null;
        }

        if ($form->settings->require_login && ($user ?? auth()->user()) === null) {
            return null;
        }

        return static::payload($form);
    }

    /**
     * Everything the renderer needs to draw a form and post its answers.
     *
     * @return array{form: array<string, mixed>, submitUrl: string, honeypotField: string, rowColumns: int}
     */
    public static function payload(Form $form): array
    {
        return [
            'form' => static::document($form),
            'submitUrl' => route((string) config('form-builder.public.name_prefix').'submit', $form->slug),
            'honeypotField' => (string) config('form-builder.submission.honeypot_field'),
            'rowColumns' => (int) config('form-builder.schema.row_columns'),
        ];
    }

    /**
     * The saved document as a browser reads it.
     *
     * Only the behaviour the page needs travels to the browser: the
     * notification recipients are the team's private setting and never leave
     * the server.
     *
     * @return array<string, mixed>
     */
    public static function document(Form $form): array
    {
        $settings = $form->settings;

        return [
            'id' => $form->id,
            'name' => $form->name,
            'slug' => $form->slug,
            'description' => $form->description,
            'status' => $form->status->value,
            'schema' => $form->schema->toArray(),
            'settings' => [
                'require_login' => $settings->require_login,
                'submit_label' => $settings->submit_label,
                'success_message' => $settings->success_message,
                'turnstile' => $settings->turnstile,
            ],
        ];
    }
}

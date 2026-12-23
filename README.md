# bubmap/form-builder

Admin-managed forms with a shared schema, public submissions and entry lists for Laravel applications.

A form is one row carrying a schema document (fields, rows, options, labels) and a settings block (login gate, bot verification, submit label, success message, notification recipients). The same saved document drives the admin editor, the public renderer and the validation a submission is checked against, so the three never disagree about what a form asks.

## Installation

Register the package in the host `composer.json` and install it:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/GavinLi312/bubmap-form-builder.git" }
    ],
    "require": {
        "bubmap/form-builder": "^0.1.0"
    }
}
```

```bash
composer update bubmap/form-builder
php artisan vendor:publish --tag=form-builder-config
php artisan vendor:publish --tag=form-builder-migrations
```

The package also requires `inertiajs/inertia-laravel`, `spatie/laravel-data`,
`spatie/laravel-query-builder` and `spatie/laravel-sluggable` in the host
application. The host owns the Inertia pages (`Forms/Show` by default, named in
config) and the admin CRUD pages the endpoints redirect back to.

## Configuration

`config/form-builder.php` holds:

| Key | Purpose |
| --- | --- |
| `tables` | Table names the package owns (`forms`, `form_submissions`). |
| `submission.throttle` | Per-IP attempt limit and decay window of the submit endpoint. |
| `submission.honeypot_field` | Hidden trap field the renderer adds and a filled one is refused. |
| `submission.limits` | Fallback bounds for text and textarea fields without their own. |
| `schema` | Editor caps: fields per form, options per field, row columns. |
| `public` | Public routes: middleware, path, name prefix, Inertia page, page on/off, controller, login route. |
| `notifications.max_recipients` | Cap on recipients one form may notify. |
| `admin` | Admin API middleware, path, name prefix and the panel route names writes redirect to. |
| `per_page` | List page size default and maximum. |
| `permissions` | Permission names the admin endpoints are gated on. |

Bot verification uses Cloudflare Turnstile when a form opts in: the host
configures `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` (see
`config/services.php` in bubmap for the `turnstile` block) and shares the site
key with the browser.

## Public side

- `GET  /forms/{slug}` — standalone page rendered through Inertia (can be turned off with `public.page_enabled`).
- `POST /forms/{slug}` — accepts one answer: honeypot check, optional Turnstile verification, schema validation, storage with a snapshot of the schema, then a queued notification to the form's recipients.

A host page can embed a form instead of routing the standalone page:
`FormEmbed::for('slug')` returns the payload for Inertia, and the host's Vue
app draws it with the `FormRenderer` component.

## Admin side

- `GET|POST|PATCH|DELETE /admin/api/forms` — form CRUD.
- `GET|PATCH /admin/api/form-submissions` — submission entries and status updates.

Permissions ship as names only; the host creates and assigns them (for example
`view-any-form`, `update-form-submission`).

## Mail

`SubmissionReceived` is queued when a form enables notifications and lists
recipients in `settings.notification`. Answer labels come from the schema
snapshot stored with the submission.

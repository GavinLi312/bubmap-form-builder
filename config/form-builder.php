<?php

use Bubmap\FormBuilder\Http\Controllers\PublicFormController;

/*
 * Defaults, not the host's copy: publish the whole file
 * (`php artisan vendor:publish --tag=form-builder-config`) before overriding
 * anything. Merging is a shallow `array_merge`, so a published file that
 * redefines one key of a block drops that block's siblings.
 */
return [

    /*
     * The tables the package owns. The host publishes the migrations, so
     * changing a name here means editing the published migration to match.
     */
    'tables' => [
        'forms' => 'forms',
        'form_submissions' => 'form_submissions',
    ],

    /*
     * How the public submit endpoint guards itself against abuse.
     */
    'submission' => [
        // Per-IP attempt limit for one form's submit endpoint.
        'throttle' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],

        // The hidden field the renderer adds as a trap: a value in it means a
        // bot filled every input it found, and the submission is rejected.
        'honeypot_field' => '_hp',

        // Bounds the rule compiler applies when a field sets none of its own.
        'limits' => [
            'text' => 255,
            'textarea' => 5000,
        ],
    ],

    /*
     * Bounds on what the admin editor may save into one schema.
     *
     * The caps keep a saved document small enough for a submission to be
     * validated against it on every request.
     */
    'schema' => [
        'max_fields' => 50,
        'max_options' => 50,
        // How many fields one row lays out side by side.
        'row_columns' => 2,
    ],

    /*
     * The public side: where a published form is served and what answers it.
     *
     * The default controller renders the package's page through Inertia and
     * takes its component name from config, so a host supplies its own
     * subclass only to add the props its chrome needs (navigation, SEO). A
     * host that gates forms behind an account names its login route here;
     * without one a guest asking for a login-only form is refused.
     *
     * The standalone page is one way to show a form; a host can also embed
     * one in its own pages through FormEmbed and the EmbeddedForm component.
     * `page_enabled` turns the standalone `forms/{slug}` page off while
     * leaving the submit endpoint up, so embeds keep answering. A host decides
     * per environment whether the standalone page is routed at all.
     */
    'public' => [
        'middleware' => ['web'],
        'path' => 'forms',
        'name_prefix' => 'forms.',
        'page' => 'Forms/Show',
        // Off means `forms/{slug}` is not routed; a published host config
        // decides this per environment.
        'page_enabled' => true,
        'controller' => PublicFormController::class,
        'login_route' => 'login',
    ],

    /*
     * Outbound mail for new submissions. Each form carries its own on/off
     * switch and recipients in `settings.notification`; this only caps how
     * many recipients one form may name.
     */
    'notifications' => [
        'max_recipients' => 5,
    ],

    /*
     * Where the admin endpoints are served and who may reach them.
     *
     * The defaults only ask for a signed-in user; a host whose admin API is
     * role-gated tightens this list with the same middleware the rest of its
     * panel uses. The routes block names the panel pages the write endpoints
     * send the admin back to.
     */
    'admin' => [
        'middleware' => ['web', 'auth'],
        'path' => 'admin/api',
        'name_prefix' => 'admin.api.',
        'routes' => [
            'index' => 'admin.forms.index',
            'edit' => 'admin.forms.edit',
            'preview' => 'admin.forms.preview',
            'submissions' => 'admin.form-submissions.index',
            'submission' => 'admin.form-submissions.show',
        ],
    ],

    /*
     * A list's page size: what a request that asks for nothing gets, and the
     * most a request can ask for.
     */
    'per_page' => [
        'default' => 10,
        'max' => 100,
    ],

    /*
     * The permissions the endpoints are gated on, following the host's
     * `{action}-{model}` naming scheme. Declared here, then created and
     * assigned by the host.
     */
    'permissions' => [
        'forms' => [
            'view_any' => 'view-any-form',
            'view' => 'view-form',
            'create' => 'create-form',
            'update' => 'update-form',
            'delete' => 'delete-form',
        ],
        'submissions' => [
            'view_any' => 'view-any-form-submission',
            'view' => 'view-form-submission',
            'update' => 'update-form-submission',
        ],
    ],

];

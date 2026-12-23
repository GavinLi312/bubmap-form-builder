<?php

use Illuminate\Support\Facades\Route;

/*
 * The public side of a form: one page that draws it and one endpoint that
 * accepts an answer. Both are keyed by the form's slug, so a form's URL is
 * stable across releases and the host can mount the group under any prefix.
 */
$middleware = (array) config('form-builder.public.middleware', ['web']);
$path = trim((string) config('form-builder.public.path', 'forms'), '/');
$namePrefix = (string) config('form-builder.public.name_prefix', 'forms.');
$controller = (string) config('form-builder.public.controller');
$pageEnabled = (bool) config('form-builder.public.page_enabled', true);

$throttle = (array) config('form-builder.submission.throttle', []);
$maxAttempts = (int) ($throttle['max_attempts'] ?? 10);
$decayMinutes = (int) ($throttle['decay_minutes'] ?? 1);

Route::middleware($middleware)
    ->prefix($path)
    ->name($namePrefix)
    ->group(function () use ($controller, $maxAttempts, $decayMinutes, $pageEnabled): void {
        // The standalone page is a development view of a form. A deployment
        // that embeds forms in its own pages turns it off, and the URL then
        // answers as not found rather than being routed at all.
        if ($pageEnabled) {
            Route::get('{slug}', [$controller, 'show'])->name('show');
        }

        // The submit endpoint writes without an admin gate, so it carries the
        // same per-IP throttle shape the host's other public writes use. It
        // stays registered whatever the standalone page does: embedded forms
        // post here from the host's own pages.
        Route::post('{slug}', [$controller, 'store'])
            ->middleware('throttle:'.$maxAttempts.','.$decayMinutes)
            ->name('submit');
    });

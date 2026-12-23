<?php

use Bubmap\FormBuilder\Http\Controllers\FormController;
use Bubmap\FormBuilder\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

/*
 * The admin endpoints for the forms grid.
 *
 * The prefix, the name prefix and the middleware all come from config, so the
 * package stays mountable wherever the host's admin API happens to live.
 */
Route::middleware((array) config('form-builder.admin.middleware'))
    ->prefix((string) config('form-builder.admin.path'))
    ->name((string) config('form-builder.admin.name_prefix'))
    ->group(function (): void {
        Route::resource('forms', FormController::class)
            ->names('forms')
            ->only('index', 'store', 'update', 'destroy');

        // The entries visitors filed. The answers stay as the visitor sent
        // them; the one write is moving an entry along its review queue.
        Route::resource('form-submissions', SubmissionController::class)
            ->names('form-submissions')
            ->only('index', 'update');
    });

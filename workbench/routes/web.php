<?php

use Illuminate\Support\Facades\Route;

/*
 * Host pages the package links to or redirects back to. The suite only follows
 * them in redirect assertions, so each one is a stub.
 */
Route::get('/login', fn (): string => 'Login')->name('login');

Route::get('/admin/forms', fn (): string => 'Forms index')->name('admin.forms.index');
Route::get('/admin/forms/{form}/edit', fn (string $form): string => 'Edit form '.$form)->name('admin.forms.edit');
Route::get('/admin/forms/{form}/preview', fn (string $form): string => 'Preview form '.$form)->name('admin.forms.preview');

Route::get('/admin/form-submissions', fn (): string => 'Submissions index')->name('admin.form-submissions.index');
Route::get('/admin/form-submissions/{submission}', fn (string $submission): string => 'Show submission '.$submission)->name('admin.form-submissions.show');

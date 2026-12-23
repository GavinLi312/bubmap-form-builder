<?php

namespace Bubmap\FormBuilder;

use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Policies\FormPolicy;
use Bubmap\FormBuilder\Policies\FormSubmissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class FormBuilderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/form-builder.php', 'form-builder');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/admin.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/public.php');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'form-builder');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'form-builder');

        Gate::policy(Form::class, FormPolicy::class);
        Gate::policy(FormSubmission::class, FormSubmissionPolicy::class);

        $this->publishes([
            __DIR__.'/../config/form-builder.php' => config_path('form-builder.php'),
        ], 'form-builder-config');

        // The host owns the migration timestamp, so the tables are created in
        // the host's own migration run rather than through loadMigrationsFrom().
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'form-builder-migrations');
    }
}

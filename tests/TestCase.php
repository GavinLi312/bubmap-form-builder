<?php

namespace Bubmap\FormBuilder\Tests;

use Bubmap\FormBuilder\FormBuilderServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\LaravelData\LaravelDataServiceProvider;
use Spatie\QueryBuilder\QueryBuilderServiceProvider;
use Spatie\Sluggable\SluggableServiceProvider;
use Workbench\App\Models\User;

/**
 * The package's test bench.
 *
 * The workbench app in `workbench/` supplies the host: its routes, views and
 * migrations are declared in `testbench.yaml`, and its account stands in for
 * the host's own user model.
 */
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;
    use WithWorkbench;

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            FormBuilderServiceProvider::class,
            LaravelDataServiceProvider::class,
            QueryBuilderServiceProvider::class,
            SluggableServiceProvider::class,
            InertiaServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('inertia.ssr.enabled', false);
        // The host owns the Inertia pages; the package only names components.
        $app['config']->set('inertia.testing.ensure_pages_exist', false);
        $app['config']->set('services.turnstile', [
            'key' => null,
            'secret' => null,
            'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'timeout' => 5,
        ]);
    }
}

<?php

namespace Bubmap\FormBuilder\Tests\Unit;

use Bubmap\FormBuilder\Tests\TestCase;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;

/**
 * The standalone `forms/{slug}` page is switched on per environment in config,
 * so the route file must not register it for a deployment that turns it off,
 * while the submit endpoint embedded forms post to stays up everywhere.
 */
class PublicPageGatingTest extends TestCase
{
    public function test_the_standalone_page_route_is_registered_where_the_page_is_enabled(): void
    {
        $this->assertTrue((bool) config('form-builder.public.page_enabled'));
        $this->assertTrue(Route::has('forms.show'));
        $this->assertTrue(Route::has('forms.submit'));
    }

    #[DefineEnvironment('disableStandalonePage')]
    public function test_the_standalone_page_route_is_not_registered_where_the_page_is_disabled(): void
    {
        $this->assertFalse(Route::has('forms.show'));
        $this->assertTrue(Route::has('forms.submit'));
    }

    protected function disableStandalonePage($app): void
    {
        $app['config']->set('form-builder.public.page_enabled', false);
    }
}

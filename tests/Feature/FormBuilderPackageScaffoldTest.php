<?php

namespace Bubmap\FormBuilder\Tests\Feature;

use Bubmap\FormBuilder\Enums\FieldType;
use Bubmap\FormBuilder\Enums\FormStatus;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\FormBuilderServiceProvider;
use Bubmap\FormBuilder\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;

class FormBuilderPackageScaffoldTest extends TestCase
{
    /**
     * Resolve a path inside the installed package, whether Composer unpacked
     * it from a dist archive or symlinked a local checkout.
     */
    private function packagePath(string $path): string
    {
        $root = dirname((new \ReflectionClass(FormBuilderServiceProvider::class))->getFileName(), 2);

        return $root.'/'.ltrim($path, '/');
    }

    public function test_the_package_provider_is_discovered(): void
    {
        $this->assertInstanceOf(
            FormBuilderServiceProvider::class,
            $this->app->getProvider(FormBuilderServiceProvider::class)
        );
    }

    public function test_the_package_config_is_merged_under_the_form_builder_key(): void
    {
        $shipped = require $this->packagePath('config/form-builder.php');

        $this->assertSame($shipped['tables'], config('form-builder.tables'));
        $this->assertSame($shipped['submission'], config('form-builder.submission'));
        $this->assertSame($shipped['notifications'], config('form-builder.notifications'));
        $this->assertSame($shipped['permissions'], config('form-builder.permissions'));
    }

    public function test_the_config_can_be_published(): void
    {
        $published = ServiceProvider::pathsToPublish(FormBuilderServiceProvider::class, 'form-builder-config');

        $this->assertCount(1, $published);

        $source = (string) array_key_first($published);

        $this->assertSame(realpath($this->packagePath('config/form-builder.php')), realpath($source));
        $this->assertSame(config_path('form-builder.php'), $published[$source]);
    }

    public function test_the_migrations_can_be_published(): void
    {
        $published = ServiceProvider::pathsToPublish(FormBuilderServiceProvider::class, 'form-builder-migrations');

        $this->assertCount(1, $published);

        $source = (string) array_key_first($published);

        $this->assertDirectoryExists($source);
        $this->assertSame(realpath($this->packagePath('database/migrations')), realpath($source));
        $this->assertSame(database_path('migrations'), $published[$source]);
    }

    public function test_the_translation_namespace_is_loaded(): void
    {
        $this->assertArrayHasKey('form-builder', Lang::getLoader()->namespaces());
    }

    public function test_the_enum_labels_resolve_from_the_package_language_file(): void
    {
        $this->assertSame('Published', FormStatus::Published->label());
        $this->assertSame('Dropdown', FieldType::Select->label());
        $this->assertSame('Spam', SubmissionStatus::Spam->label());
    }

    // The package is meant to be liftable into another application, which only
    // holds while nothing under src/ imports a host class.
    public function test_the_package_source_has_no_reference_to_the_host_namespace(): void
    {
        $files = File::allFiles($this->packagePath('src'));

        foreach ($files as $file) {
            $contents = $file->getContents();

            foreach (['use App\\', 'new App\\', '\\App\\', 'Database\\Factories', 'Database\\Seeders'] as $reference) {
                $this->assertStringNotContainsString(
                    $reference,
                    $contents,
                    "{$file->getRelativePathname()} reaches into the host namespace."
                );
            }
        }
    }
}

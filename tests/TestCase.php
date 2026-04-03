<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests;

use Hristijans\SpatieAgentTools\SpatieAgentToolsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            ActivitylogServiceProvider::class,
            MediaLibraryServiceProvider::class,
            PermissionServiceProvider::class,
            SpatieAgentToolsServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('permission.testing', true);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->artisan('vendor:publish', [
            '--provider' => ActivitylogServiceProvider::class,
            '--tag' => 'activitylog-migrations',
        ])->run();

        $this->artisan('vendor:publish', [
            '--provider' => MediaLibraryServiceProvider::class,
            '--tag' => 'medialibrary-migrations',
        ])->run();

        $this->artisan('vendor:publish', [
            '--provider' => PermissionServiceProvider::class,
            '--tag' => 'permission-migrations',
        ])->run();

        $this->loadMigrationsFrom($this->app->databasePath('migrations'));
    }
}

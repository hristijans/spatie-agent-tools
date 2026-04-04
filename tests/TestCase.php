<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests;

use Hristijans\SpatieAgentTools\SpatieAgentToolsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\Tags\TagsServiceProvider;
use Spatie\LaravelSettings\LaravelSettingsServiceProvider;
use Spatie\Translatable\TranslatableServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            ActivitylogServiceProvider::class,
            MediaLibraryServiceProvider::class,
            PermissionServiceProvider::class,
            TagsServiceProvider::class,
            TranslatableServiceProvider::class,
            LaravelSettingsServiceProvider::class,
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

        $app['config']->set('settings.settings', [
            TestSettings::class,
        ]);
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

        $this->artisan('vendor:publish', [
            '--provider' => TagsServiceProvider::class,
            '--tag' => 'tags-migrations',
        ])->run();

        $this->loadMigrationsFrom($this->app->databasePath('migrations'));

        Schema::create('test_models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->index();
            $table->string('name');
            $table->text('payload');
            $table->boolean('locked')->default(false);
            $table->timestamps();

            $table->unique(['group', 'name']);
        });

        Schema::create('translatable_test_models', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('description')->nullable();
            $table->timestamps();
        });
    }
}

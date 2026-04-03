<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests;

use Hristijans\SpatieAgentTools\SpatieAgentToolsServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ActivitylogServiceProvider::class,
            PermissionServiceProvider::class,
            SpatieAgentToolsServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../vendor/spatie/laravel-activitylog/database/migrations');
        $this->loadMigrationsFrom(__DIR__ . '/../vendor/spatie/laravel-permission/database/migrations');
    }
}

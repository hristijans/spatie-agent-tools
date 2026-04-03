<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools;

use Illuminate\Support\ServiceProvider;

class SpatieAgentToolsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/spatie-agent-tools.php', 'spatie-agent-tools');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/spatie-agent-tools.php' => config_path('spatie-agent-tools.php'),
            ], 'spatie-agent-tools-config');
        }
    }
}

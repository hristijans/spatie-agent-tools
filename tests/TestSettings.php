<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests;

use Spatie\LaravelSettings\Settings;

class TestSettings extends Settings
{
    public string $site_name;

    public string $site_url;

    public bool $active;

    public static function group(): string
    {
        return 'test';
    }
}

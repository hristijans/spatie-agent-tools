# Spatie Agent Tools

Laravel AI SDK agent tools for Spatie packages. Drop-in tools that give your AI agents the ability to interact with popular Spatie packages.

## Installation

```bash
composer require hristijans/spatie-agent-tools
```

The package auto-discovers its service provider — no manual registration needed.

## Available Tools

| Tool | Spatie Package | Description |
|------|---------------|-------------|
| [`QueryActivityLogTool`](docs/activity-log.md) | `spatie/laravel-activitylog` | Query and filter activity log entries |
| [`QueryPermissionsTool`](docs/laravel-permission.md) | `spatie/laravel-permission` | Query roles, permissions, and user access |

## Quick Start

Register any tool on your Laravel AI SDK agent:

```php
use Hristijans\SpatieAgentTools\Tools\QueryActivityLogTool;
use Laravel\Ai\Agents\Agent;
use Laravel\Ai\Contracts\HasTools;

class MyAgent implements Agent, HasTools
{
    public function tools(): iterable
    {
        return [
            new QueryActivityLogTool,
            new \Hristijans\SpatieAgentTools\Tools\QueryPermissionsTool,
        ];
    }
}
```

Your agent can now query activity logs through natural language — no extra configuration required.

## Requirements

- PHP 8.5+
- Laravel 13+
- Laravel AI SDK

Each tool requires its corresponding Spatie package to be installed. See individual tool documentation for specific requirements.

## Documentation

Comprehensive documentation for each tool is available in the [`docs/`](docs/) directory:

- [Activity Log Tool](docs/activity-log.md)
- [Laravel Permission Tool](docs/laravel-permission.md)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

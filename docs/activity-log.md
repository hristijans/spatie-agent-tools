# Activity Log Tool

Gives your AI agent the ability to query and filter activity log entries recorded by [`spatie/laravel-activitylog`](https://github.com/spatie/laravel-activitylog).

## Requirements

```bash
composer require spatie/laravel-activitylog
```

Follow the [spatie/laravel-activitylog installation guide](https://spatie.be/docs/laravel-activitylog/v4/installation-and-setup) to publish and run the migrations.

## Registration

```php
use Hristijans\SpatieAgentTools\Tools\QueryActivityLogTool;

public function tools(): iterable
{
    return [
        new QueryActivityLogTool,
    ];
}
```

## What the Agent Can Do

Once registered, the agent can answer questions like:

- "Show me the latest activity logs"
- "What changes were made to orders today?"
- "Show me all auth-related activity for user 5"
- "What happened in the payment log between March 1st and March 15th?"

## Parameters

All parameters are optional. When none are provided, the tool returns the 25 most recent activity log entries.

| Parameter | Type | Description |
|-----------|------|-------------|
| `log_name` | `string` | Filter by log name (e.g. `"default"`, `"auth"`, `"payment"`). |
| `causer_type` | `string` | Filter by the model class that caused the activity (e.g. `"App\Models\User"`). |
| `causer_id` | `integer` | Filter by the ID of the causer model. |
| `subject_type` | `string` | Filter by the model class the activity was performed on (e.g. `"App\Models\Order"`). |
| `subject_id` | `integer` | Filter by the ID of the subject model. |
| `description` | `string` | Partial match on the activity description text. |
| `from` | `string` | Only return activities from this date onward (`Y-m-d` format). |
| `to` | `string` | Only return activities up to and including this date (`Y-m-d` format). |
| `limit` | `integer` | Maximum number of results (1–100). Defaults to `25`. |

## Response Format

The tool returns a JSON array. Each entry contains:

```json
[
    {
        "id": 1,
        "log_name": "default",
        "description": "updated",
        "causer": "App\\Models\\User#1",
        "subject": "App\\Models\\Order#42",
        "properties": {
            "old": {
                "status": "pending"
            },
            "attributes": {
                "status": "shipped"
            }
        },
        "created_at": "2026-04-03T12:00:00+00:00"
    }
]
```

| Field | Description |
|-------|-------------|
| `id` | The activity log entry ID. |
| `log_name` | Which log channel this activity belongs to. |
| `description` | The activity description (e.g. `"created"`, `"updated"`, `"deleted"`). |
| `causer` | Who performed the action, formatted as `Type#ID`, or `null` if unknown. |
| `subject` | What was acted upon, formatted as `Type#ID`, or `null` if not applicable. |
| `properties` | Additional metadata. For model events, contains `old` and `attributes` keys showing what changed. |
| `created_at` | ISO 8601 timestamp of when the activity occurred. |

## Examples

### Retrieve recent activity for a specific user

```
"Show me the last 10 activities caused by user 5"
```

The agent calls the tool with:

```json
{
    "causer_type": "App\\Models\\User",
    "causer_id": 5,
    "limit": 10
}
```

### Filter by log name and date range

```
"What happened in the auth log this week?"
```

The agent calls the tool with:

```json
{
    "log_name": "auth",
    "from": "2026-03-30",
    "to": "2026-04-03"
}
```

### Search by description

```
"Find all delete activities"
```

The agent calls the tool with:

```json
{
    "description": "deleted"
}
```

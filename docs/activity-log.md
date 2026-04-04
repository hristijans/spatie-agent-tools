# Activity Log Tool

`QueryActivityLogTool` — gives your AI agent the ability to query and filter activity log entries recorded by [`spatie/laravel-activitylog`](https://github.com/spatie/laravel-activitylog).

---

## Requirements

This tool requires the `spatie/laravel-activitylog` package to be installed and configured in your application:

```bash
composer require spatie/laravel-activitylog
```

Follow the [spatie/laravel-activitylog installation guide](https://spatie.be/docs/laravel-activitylog/v4/installation-and-setup) to publish and run the migrations.

## Registration

Add the tool to your agent's `tools()` method:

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

Once registered, the agent can answer natural language questions like:

- "Show me the latest activity logs"
- "What changes were made to orders today?"
- "Show me all auth-related activity for user 5"
- "What happened in the payment log between March 1st and March 15th?"
- "Find all delete activities from last week"
- "Who updated product 42?"

## How Parameters Are Passed

When the agent runs, the following happens internally:

1. **Schema registration** — Laravel AI SDK calls the tool's `schema()` method, wraps the result in an `ObjectSchema`, and sends it to the AI provider (OpenAI, Anthropic, etc.) as part of the tool definition.
2. **AI decides to call the tool** — Based on the user's natural language prompt (e.g. "Show me auth activity for user 5"), the AI model returns a tool call response containing a JSON object of arguments that match the schema (e.g. `{"causer_type": "App\\Models\\User", "causer_id": 5}`).
3. **Request creation** — Laravel normalizes the returned arguments into an array and creates a `new Request($arguments)` instance.
4. **Tool execution** — Laravel calls `handle(Request $request)` on the tool. Inside `handle()`, the parameters are accessed via `$request->toArray()` or array access like `$request['log_name']`.

You never call the tool directly — the agent loop handles the entire cycle. The JSON examples below represent the arguments the AI model sends automatically.

## Parameters

All parameters are optional. When none are provided, the tool returns the 25 most recent activity log entries.

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `log_name` | `string` | No | Filter by log name (e.g. `"default"`, `"auth"`, `"payment"`). |
| `causer_type` | `string` | No | Filter by the model class that caused the activity (e.g. `"App\Models\User"`). |
| `causer_id` | `integer` | No | Filter by the ID of the causer model. |
| `subject_type` | `string` | No | Filter by the model class the activity was performed on (e.g. `"App\Models\Order"`). |
| `subject_id` | `integer` | No | Filter by the ID of the subject model. |
| `description` | `string` | No | Partial match on the activity description text. |
| `from` | `string` | No | Only return activities from this date onward (`Y-m-d` format). |
| `to` | `string` | No | Only return activities up to and including this date (`Y-m-d` format). |
| `limit` | `integer` | No | Maximum number of results (1–100). Defaults to `25`. |

## Response Format

The tool returns a JSON array of activity entries, ordered by most recent first.

### Example Response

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

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | `integer` | The activity log entry ID. |
| `log_name` | `string` | Which log channel this activity belongs to. |
| `description` | `string` | The activity description (e.g. `"created"`, `"updated"`, `"deleted"`). |
| `causer` | `string\|null` | Who performed the action, formatted as `Type#ID`, or `null` if unknown. |
| `subject` | `string\|null` | What was acted upon, formatted as `Type#ID`, or `null` if not applicable. |
| `properties` | `object` | Additional metadata. For model events, contains `old` and `attributes` keys showing what changed. |
| `created_at` | `string` | ISO 8601 timestamp of when the activity occurred. |

## Examples

### Retrieve recent activity for a specific user

> "Show me the last 10 activities caused by user 5"

```json
{
    "causer_type": "App\\Models\\User",
    "causer_id": 5,
    "limit": 10
}
```

### Filter by log name and date range

> "What happened in the auth log this week?"

```json
{
    "log_name": "auth",
    "from": "2026-03-30",
    "to": "2026-04-03"
}
```

### Search by description

> "Find all delete activities"

```json
{
    "description": "deleted"
}
```

### Track changes to a specific model

> "Who changed order 42 and what did they change?"

```json
{
    "subject_type": "App\\Models\\Order",
    "subject_id": 42
}
```

### Combine multiple filters

> "Show me all updates made by admins in the payment log this month"

```json
{
    "log_name": "payment",
    "causer_type": "App\\Models\\User",
    "description": "updated",
    "from": "2026-04-01",
    "to": "2026-04-30"
}
```

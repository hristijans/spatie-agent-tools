# Tags Tool

`QueryTagsTool` — gives your AI agent the ability to query tags managed by [`spatie/laravel-tags`](https://github.com/spatie/laravel-tags).

---

## Requirements

This tool requires the `spatie/laravel-tags` package to be installed and configured in your application:

```bash
composer require spatie/laravel-tags
```

Follow the [spatie/laravel-tags installation guide](https://spatie.be/docs/laravel-tags/v4/installation-and-setup) to publish and run the migrations.

## Registration

Add the tool to your agent's `tools()` method:

```php
use Hristijans\SpatieAgentTools\Tools\QueryTagsTool;

public function tools(): iterable
{
    return [
        new QueryTagsTool,
    ];
}
```

## What the Agent Can Do

Once registered, the agent can answer natural language questions like:

- "List all tags in the system"
- "Show me all color tags"
- "Search for tags containing 'laravel'"
- "What tag types exist?"
- "What tags are on post 42?"
- "Which posts are tagged with 'featured'?"

## How Parameters Are Passed

When the agent runs, the following happens internally:

1. **Schema registration** — Laravel AI SDK calls the tool's `schema()` method, wraps the result in an `ObjectSchema`, and sends it to the AI provider (OpenAI, Anthropic, etc.) as part of the tool definition.
2. **AI decides to call the tool** — Based on the user's natural language prompt (e.g. "What tags are on post 42?"), the AI model returns a tool call response containing a JSON object of arguments that match the schema (e.g. `{"action": "model_tags", "model_type": "App\\Models\\Post", "model_id": 42}`).
3. **Request creation** — Laravel normalizes the returned arguments into an array and creates a `new Request($arguments)` instance.
4. **Tool execution** — Laravel calls `handle(Request $request)` on the tool. Inside `handle()`, the parameters are accessed via `$request->toArray()` or array access like `$request['action']`.

You never call the tool directly — the agent loop handles the entire cycle. The JSON examples below represent the arguments the AI model sends automatically.

## Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `action` | `string` | **Yes** | The query to perform. One of: `list_tags`, `search_tags`, `list_types`, `model_tags`, `tagged_models`. |
| `type` | `string` | No | Filter tags by type (e.g. `"category"`, `"color"`, `"skill"`). Used with `list_tags`, `search_tags`, and `model_tags`. |
| `search` | `string` | For `search_tags` | Search for tags where the name contains this text. |
| `model_type` | `string` | For `model_tags`, `tagged_models` | The model class (e.g. `"App\Models\Post"`). |
| `model_id` | `integer` | For `model_tags` | The model ID to look up tags for. |
| `tag_name` | `string` | For `tagged_models` | The tag name to find associated models for. |
| `limit` | `integer` | No | Maximum number of results (1–100). Defaults to `25`. |

## Actions

### `list_tags`

Returns all tags, optionally filtered by `type`. Results are ordered by `order_column`.

#### Example Response

```json
[
    {
        "id": 1,
        "name": "laravel",
        "slug": "laravel",
        "type": "technology",
        "order_column": 1,
        "created_at": "2026-04-03T12:00:00+00:00"
    },
    {
        "id": 2,
        "name": "php",
        "slug": "php",
        "type": "technology",
        "order_column": 2,
        "created_at": "2026-04-03T12:00:00+00:00"
    }
]
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | `integer` | The tag ID. |
| `name` | `string` | The tag name. |
| `slug` | `string` | The URL-friendly slug. |
| `type` | `string\|null` | The tag type, or `null` if untyped. |
| `order_column` | `integer\|null` | The sort order value. |
| `created_at` | `string` | ISO 8601 timestamp of when the tag was created. |

---

### `search_tags`

Searches for tags where the name contains the given text. Optionally filtered by `type`.

#### Example Response

```json
[
    {
        "id": 1,
        "name": "laravel",
        "slug": "laravel",
        "type": null,
        "order_column": 1,
        "created_at": "2026-04-03T12:00:00+00:00"
    },
    {
        "id": 3,
        "name": "laravel-tags",
        "slug": "laravel-tags",
        "type": null,
        "order_column": 3,
        "created_at": "2026-04-03T12:00:00+00:00"
    }
]
```

---

### `list_types`

Returns all distinct tag types in the system (excludes untyped tags).

#### Example Response

```json
["category", "color", "language"]
```

---

### `model_tags`

Returns all tags attached to a specific model. Requires `model_type` and `model_id`. Optionally filtered by `type`.

#### Example Response

```json
[
    {
        "id": 1,
        "name": "featured",
        "slug": "featured",
        "type": null,
        "order_column": 1,
        "created_at": "2026-04-03T12:00:00+00:00"
    },
    {
        "id": 5,
        "name": "red",
        "slug": "red",
        "type": "color",
        "order_column": 1,
        "created_at": "2026-04-03T12:00:00+00:00"
    }
]
```

---

### `tagged_models`

Returns all models of a given type that have a specific tag. Requires `model_type` and `tag_name`. Optionally filtered by `type`.

#### Example Response

```json
[
    {
        "model_type": "App\\Models\\Post",
        "model_id": 1
    },
    {
        "model_type": "App\\Models\\Post",
        "model_id": 7
    }
]
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `model_type` | `string` | The model class. |
| `model_id` | `integer` | The model ID. |

## Examples

### List all tags

> "Show me all tags in the system"

```json
{
    "action": "list_tags"
}
```

### List tags by type

> "Show me all color tags"

```json
{
    "action": "list_tags",
    "type": "color"
}
```

### Search for tags

> "Find tags containing 'laravel'"

```json
{
    "action": "search_tags",
    "search": "laravel"
}
```

### Discover available tag types

> "What tag types are in use?"

```json
{
    "action": "list_types"
}
```

### See what tags a model has

> "What tags are on post 42?"

```json
{
    "action": "model_tags",
    "model_type": "App\\Models\\Post",
    "model_id": 42
}
```

### Find models with a specific tag

> "Which posts are tagged 'featured'?"

```json
{
    "action": "tagged_models",
    "model_type": "App\\Models\\Post",
    "tag_name": "featured"
}
```

### Find models with a typed tag

> "Which products have the 'red' color tag?"

```json
{
    "action": "tagged_models",
    "model_type": "App\\Models\\Product",
    "tag_name": "red",
    "type": "color"
}
```

# Settings Tool

`QuerySettingsTool` — gives your AI agent the ability to query application settings managed by [`spatie/laravel-settings`](https://github.com/spatie/laravel-settings).

---

## Requirements

This tool requires the `spatie/laravel-settings` package to be installed and configured in your application:

```bash
composer require spatie/laravel-settings
```

Follow the [spatie/laravel-settings installation guide](https://github.com/spatie/laravel-settings#installation) to publish the config, create your settings classes, and run the migrations.

## Registration

Add the tool to your agent's `tools()` method:

```php
use Hristijans\SpatieAgentTools\Tools\QuerySettingsTool;

public function tools(): iterable
{
    return [
        new QuerySettingsTool,
    ];
}
```

## What the Agent Can Do

Once registered, the agent can answer natural language questions like:

- "What settings groups are registered in the app?"
- "Show me the current general settings"
- "What is the site name setting?"
- "Which settings properties are locked?"
- "Show me all the notification settings values"

## How Parameters Are Passed

When the agent runs, the following happens internally:

1. **Schema registration** — Laravel AI SDK calls the tool's `schema()` method, wraps the result in an `ObjectSchema`, and sends it to the AI provider (OpenAI, Anthropic, etc.) as part of the tool definition.
2. **AI decides to call the tool** — Based on the user's natural language prompt (e.g. "Show me the general settings"), the AI model returns a tool call response containing a JSON object of arguments that match the schema (e.g. `{"action": "get_settings", "settings_class": "App\\Settings\\GeneralSettings"}`).
3. **Request creation** — Laravel normalizes the returned arguments into an array and creates a `new Request($arguments)` instance.
4. **Tool execution** — Laravel calls `handle(Request $request)` on the tool. Inside `handle()`, the parameters are accessed via `$request->toArray()` or array access like `$request['action']`.

You never call the tool directly — the agent loop handles the entire cycle. The JSON examples below represent the arguments the AI model sends automatically.

## Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `action` | `string` | **Yes** | The query to perform. One of: `list_groups`, `get_settings`, `get_property`, `locked_properties`. |
| `settings_class` | `string` | For most actions | The fully qualified settings class name (e.g. `"App\Settings\GeneralSettings"`). Required for all actions except `list_groups`. |
| `property` | `string` | For `get_property` | The property name to read. |

## Actions

### `list_groups`

Returns all registered settings groups with their class names and property lists. No additional parameters required.

#### Example Response

```json
[
    {
        "class": "App\\Settings\\GeneralSettings",
        "group": "general",
        "properties": ["site_name", "site_url", "active"]
    },
    {
        "class": "App\\Settings\\NotificationSettings",
        "group": "notifications",
        "properties": ["email_enabled", "slack_webhook", "digest_frequency"]
    }
]
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `class` | `string` | The fully qualified settings class name. |
| `group` | `string` | The settings group identifier. |
| `properties` | `array` | List of public property names defined on the settings class. |

---

### `get_settings`

Returns all current values for a settings group, along with which properties are locked.

#### Example Response

```json
{
    "class": "App\\Settings\\GeneralSettings",
    "group": "general",
    "values": {
        "site_name": "My Application",
        "site_url": "https://example.com",
        "active": true
    },
    "locked": ["site_url"]
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `class` | `string` | The settings class name. |
| `group` | `string` | The settings group identifier. |
| `values` | `object` | An object of all property names and their current values. |
| `locked` | `array` | List of property names that are currently locked. |

---

### `get_property`

Returns the current value of a single property and whether it is locked.

#### Example Response

```json
{
    "class": "App\\Settings\\GeneralSettings",
    "group": "general",
    "property": "site_name",
    "value": "My Application",
    "locked": false
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `class` | `string` | The settings class name. |
| `group` | `string` | The settings group identifier. |
| `property` | `string` | The property that was queried. |
| `value` | `mixed` | The current value of the property. |
| `locked` | `boolean` | Whether this property is currently locked. |

---

### `locked_properties`

Returns which properties in a settings group are currently locked (protected from modification).

#### Example Response

```json
{
    "class": "App\\Settings\\GeneralSettings",
    "group": "general",
    "locked": ["site_url"]
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `class` | `string` | The settings class name. |
| `group` | `string` | The settings group identifier. |
| `locked` | `array` | List of property names that are currently locked. Empty array if none are locked. |

## Examples

### List all registered settings groups

> "What settings are available in the app?"

```json
{
    "action": "list_groups"
}
```

### Read all values from a settings group

> "Show me the current general settings"

```json
{
    "action": "get_settings",
    "settings_class": "App\\Settings\\GeneralSettings"
}
```

### Read a specific property

> "What is the site name?"

```json
{
    "action": "get_property",
    "settings_class": "App\\Settings\\GeneralSettings",
    "property": "site_name"
}
```

### Check locked properties

> "Which general settings are locked?"

```json
{
    "action": "locked_properties",
    "settings_class": "App\\Settings\\GeneralSettings"
}
```

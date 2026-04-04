# Translatable Tool

`QueryTranslatableTool` — gives your AI agent the ability to query translations on models using [`spatie/laravel-translatable`](https://github.com/spatie/laravel-translatable).

---

## Requirements

This tool requires the `spatie/laravel-translatable` package to be installed and configured in your application:

```bash
composer require spatie/laravel-translatable
```

Follow the [spatie/laravel-translatable installation guide](https://spatie.be/docs/laravel-translatable/v6/installation-setup) to set up your models with the `HasTranslations` trait.

## Registration

Add the tool to your agent's `tools()` method:

```php
use Hristijans\SpatieAgentTools\Tools\QueryTranslatableTool;

public function tools(): iterable
{
    return [
        new QueryTranslatableTool,
    ];
}
```

## What the Agent Can Do

Once registered, the agent can answer natural language questions like:

- "Show me all translations for post 42"
- "What is the French title of product 10?"
- "Which locales have translations for the name attribute on article 7?"
- "What attributes are translatable on the Post model?"
- "Which translations are missing for product 5?"
- "Find all posts that have a Dutch translation for the title"

## How Parameters Are Passed

When the agent runs, the following happens internally:

1. **Schema registration** — Laravel AI SDK calls the tool's `schema()` method, wraps the result in an `ObjectSchema`, and sends it to the AI provider (OpenAI, Anthropic, etc.) as part of the tool definition.
2. **AI decides to call the tool** — Based on the user's natural language prompt (e.g. "Show me all translations for post 42"), the AI model returns a tool call response containing a JSON object of arguments that match the schema (e.g. `{"action": "get_translations", "model_type": "App\\Models\\Post", "model_id": 42}`).
3. **Request creation** — Laravel normalizes the returned arguments into an array and creates a `new Request($arguments)` instance.
4. **Tool execution** — Laravel calls `handle(Request $request)` on the tool. Inside `handle()`, the parameters are accessed via `$request->toArray()` or array access like `$request['action']`.

You never call the tool directly — the agent loop handles the entire cycle. The JSON examples below represent the arguments the AI model sends automatically.

## Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `action` | `string` | **Yes** | The query to perform. One of: `get_translations`, `get_translation`, `translated_locales`, `translatable_attributes`, `missing_translations`, `models_with_locale`. |
| `model_type` | `string` | **Yes** | The model class (e.g. `"App\Models\Post"`). Required for all actions. |
| `model_id` | `integer` | For most actions | The model ID. Required for all actions except `translatable_attributes` and `models_with_locale`. |
| `attribute` | `string` | For some actions | The translatable attribute name (e.g. `"name"`, `"description"`). Required for `get_translation` and `models_with_locale`. Optional for `get_translations` and `translated_locales` to scope to a single attribute. |
| `locale` | `string` | For some actions | The locale code (e.g. `"en"`, `"nl"`, `"de"`). Required for `get_translation` and `models_with_locale`. Optional for `missing_translations` to check a specific locale. |
| `limit` | `integer` | No | Maximum number of results (1–100). Defaults to `25`. Used with `models_with_locale`. |

## Actions

### `get_translations`

Returns all translations for a model. Optionally scoped to a single `attribute`.

#### Example Response

```json
{
    "model": "App\\Models\\Post#42",
    "translations": {
        "title": {
            "en": "Hello World",
            "nl": "Hallo Wereld",
            "de": "Hallo Welt"
        },
        "description": {
            "en": "A sample post",
            "nl": "Een voorbeeldbericht"
        }
    }
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `model` | `string` | The model, formatted as `Type#ID`. |
| `translations` | `object` | An object keyed by attribute name, each containing a locale-to-value map. When `attribute` is provided, only that attribute's translations are returned as a flat locale-to-value map. |

---

### `get_translation`

Returns a single translation for a specific attribute and locale, with and without fallback.

#### Example Response

```json
{
    "model": "App\\Models\\Post#42",
    "attribute": "title",
    "locale": "fr",
    "value": null,
    "value_with_fallback": "Hello World"
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `model` | `string` | The model, formatted as `Type#ID`. |
| `attribute` | `string` | The attribute that was queried. |
| `locale` | `string` | The locale that was queried. |
| `value` | `string\|null` | The translation in the exact locale, or `null` if not found. |
| `value_with_fallback` | `string\|null` | The translation with fallback locale applied. |

---

### `translated_locales`

Returns which locales have translations for a model. Optionally scoped to a single `attribute`.

#### Example Response (all attributes)

```json
{
    "model": "App\\Models\\Post#42",
    "locales_per_attribute": {
        "title": ["en", "nl", "de"],
        "description": ["en", "nl"]
    }
}
```

#### Example Response (single attribute)

```json
{
    "model": "App\\Models\\Post#42",
    "attribute": "title",
    "locales": ["en", "nl", "de"]
}
```

---

### `translatable_attributes`

Returns the list of attributes marked as translatable on a model. Does not require `model_id`.

#### Example Response

```json
{
    "model_type": "App\\Models\\Post",
    "translatable_attributes": ["title", "description", "meta_description"]
}
```

---

### `missing_translations`

Returns which translations are missing for a model. Compares each translatable attribute against all locales the model uses. Optionally filtered by a specific `locale`.

#### Example Response

```json
{
    "model": "App\\Models\\Post#42",
    "missing_translations": {
        "description": ["de"],
        "meta_description": ["nl", "de"]
    }
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `model` | `string` | The model, formatted as `Type#ID`. |
| `missing_translations` | `object` | An object keyed by attribute name, each containing an array of locales that are missing. Empty attributes (no missing translations) are omitted. |

---

### `models_with_locale`

Returns models of a given type that have a translation in a specific locale for a given attribute. Requires `model_type`, `attribute`, and `locale`.

#### Example Response

```json
[
    {
        "model_type": "App\\Models\\Post",
        "model_id": 1,
        "value": "Hallo Wereld"
    },
    {
        "model_type": "App\\Models\\Post",
        "model_id": 7,
        "value": "Nog een bericht"
    }
]
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `model_type` | `string` | The model class. |
| `model_id` | `integer` | The model ID. |
| `value` | `string` | The translation value in the requested locale. |

## Examples

### Get all translations for a model

> "Show me all translations for post 42"

```json
{
    "action": "get_translations",
    "model_type": "App\\Models\\Post",
    "model_id": 42
}
```

### Get translations for a single attribute

> "What are the title translations for product 10?"

```json
{
    "action": "get_translations",
    "model_type": "App\\Models\\Product",
    "model_id": 10,
    "attribute": "title"
}
```

### Get a specific locale translation

> "What is the French description of article 7?"

```json
{
    "action": "get_translation",
    "model_type": "App\\Models\\Article",
    "model_id": 7,
    "attribute": "description",
    "locale": "fr"
}
```

### Check which locales exist

> "Which languages is post 42 translated into?"

```json
{
    "action": "translated_locales",
    "model_type": "App\\Models\\Post",
    "model_id": 42
}
```

### Discover translatable attributes

> "What attributes are translatable on the Product model?"

```json
{
    "action": "translatable_attributes",
    "model_type": "App\\Models\\Product"
}
```

### Find missing translations

> "Which translations are missing for post 42?"

```json
{
    "action": "missing_translations",
    "model_type": "App\\Models\\Post",
    "model_id": 42
}
```

### Find missing translations for a specific locale

> "Is post 42 missing any German translations?"

```json
{
    "action": "missing_translations",
    "model_type": "App\\Models\\Post",
    "model_id": 42,
    "locale": "de"
}
```

### Find models with a specific locale

> "Which posts have a Dutch title?"

```json
{
    "action": "models_with_locale",
    "model_type": "App\\Models\\Post",
    "attribute": "title",
    "locale": "nl"
}
```

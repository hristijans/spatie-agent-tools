# Media Library Tool

`QueryMediaLibraryTool` — gives your AI agent the ability to query media files managed by [`spatie/laravel-medialibrary`](https://github.com/spatie/laravel-medialibrary).

---

## Requirements

This tool requires the `spatie/laravel-medialibrary` package to be installed and configured in your application:

```bash
composer require spatie/laravel-medialibrary
```

Follow the [spatie/laravel-medialibrary installation guide](https://spatie.be/docs/laravel-medialibrary/v11/installation-setup) to publish and run the migrations.

## Registration

Add the tool to your agent's `tools()` method:

```php
use Hristijans\SpatieAgentTools\Tools\QueryMediaLibraryTool;

public function tools(): iterable
{
    return [
        new QueryMediaLibraryTool,
    ];
}
```

## What the Agent Can Do

Once registered, the agent can answer natural language questions like:

- "Show me all uploaded images"
- "What files are attached to product 42?"
- "List all PDFs in the documents collection"
- "Find the largest files on the s3 disk"
- "What media was uploaded this week?"
- "Search for files with 'invoice' in the name"

## How Parameters Are Passed

When the agent runs, the following happens internally:

1. **Schema registration** — Laravel AI SDK calls the tool's `schema()` method, wraps the result in an `ObjectSchema`, and sends it to the AI provider (OpenAI, Anthropic, etc.) as part of the tool definition.
2. **AI decides to call the tool** — Based on the user's natural language prompt (e.g. "Show me all images for product 42"), the AI model returns a tool call response containing a JSON object of arguments that match the schema (e.g. `{"model_type": "App\\Models\\Product", "model_id": 42, "collection_name": "images"}`).
3. **Request creation** — Laravel normalizes the returned arguments into an array and creates a `new Request($arguments)` instance.
4. **Tool execution** — Laravel calls `handle(Request $request)` on the tool. Inside `handle()`, the parameters are accessed via `$request->toArray()` or array access like `$request['model_type']`.

You never call the tool directly — the agent loop handles the entire cycle. The JSON examples below represent the arguments the AI model sends automatically.

## Parameters

All parameters are optional. When none are provided, the tool returns the 25 most recent media entries.

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `model_type` | `string` | No | Filter by the model class the media belongs to (e.g. `"App\Models\Product"`). |
| `model_id` | `integer` | No | Filter by the model ID the media belongs to. |
| `collection_name` | `string` | No | Filter by collection name (e.g. `"images"`, `"documents"`, `"downloads"`). |
| `mime_type` | `string` | No | Filter by mime type prefix (e.g. `"image"` matches all image types, `"application/pdf"` matches PDFs specifically). |
| `disk` | `string` | No | Filter by storage disk (e.g. `"public"`, `"s3"`). |
| `file_name` | `string` | No | Partial match on the file name. |
| `from` | `string` | No | Only return media uploaded from this date onward (`Y-m-d` format). |
| `to` | `string` | No | Only return media uploaded up to and including this date (`Y-m-d` format). |
| `order_by` | `string` | No | Column to sort by. One of: `"created_at"` (default), `"size"`, `"file_name"`, `"order_column"`. |
| `order_direction` | `string` | No | Sort direction. One of: `"asc"`, `"desc"` (default). |
| `limit` | `integer` | No | Maximum number of results (1–100). Defaults to `25`. |

## Response Format

The tool returns a JSON array of media entries.

### Example Response

```json
[
    {
        "id": 1,
        "model": "App\\Models\\Product#42",
        "collection_name": "images",
        "name": "product-hero",
        "file_name": "product-hero.jpg",
        "mime_type": "image/jpeg",
        "disk": "public",
        "size": 245760,
        "human_readable_size": "240 KB",
        "custom_properties": {
            "alt": "Product hero image"
        },
        "url": "/storage/1/product-hero.jpg",
        "created_at": "2026-04-03T12:00:00+00:00"
    }
]
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | `integer` | The media record ID. |
| `model` | `string\|null` | The owning model, formatted as `Type#ID`, or `null` if not associated. |
| `collection_name` | `string` | Which media collection this item belongs to. |
| `name` | `string` | The human-readable name of the media. |
| `file_name` | `string` | The actual file name on disk. |
| `mime_type` | `string` | The file's MIME type (e.g. `"image/jpeg"`, `"application/pdf"`). |
| `disk` | `string` | Which filesystem disk the file is stored on. |
| `size` | `integer` | File size in bytes. |
| `human_readable_size` | `string` | File size in a human-friendly format (e.g. `"240 KB"`, `"1.2 MB"`). |
| `custom_properties` | `object` | Any custom metadata stored on the media item. |
| `url` | `string` | The public URL to the original file. |
| `created_at` | `string` | ISO 8601 timestamp of when the media was uploaded. |

## Examples

### List all images for a specific model

> "Show me all images attached to product 42"

```json
{
    "model_type": "App\\Models\\Product",
    "model_id": 42,
    "collection_name": "images"
}
```

### Find the largest files

> "What are the 5 biggest files in the media library?"

```json
{
    "order_by": "size",
    "order_direction": "desc",
    "limit": 5
}
```

### Search for PDFs uploaded in a date range

> "List all PDFs uploaded in March 2026"

```json
{
    "mime_type": "application/pdf",
    "from": "2026-03-01",
    "to": "2026-03-31"
}
```

### Find files by name

> "Find any media files with 'invoice' in the name"

```json
{
    "file_name": "invoice"
}
```

### List all files on a specific disk

> "Show me everything stored on S3"

```json
{
    "disk": "s3"
}
```

### Browse a collection sorted by name

> "List all documents alphabetically"

```json
{
    "collection_name": "documents",
    "order_by": "file_name",
    "order_direction": "asc"
}
```

### Find all videos for a user

> "Show me all video uploads belonging to user 7"

```json
{
    "model_type": "App\\Models\\User",
    "model_id": 7,
    "mime_type": "video"
}
```

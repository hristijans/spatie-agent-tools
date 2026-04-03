<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Stringable;

class QueryMediaLibraryTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Query the media library managed by spatie/laravel-medialibrary. '
            . 'Retrieve media items filtered by model, collection, mime type, disk, file name, or date range. '
            . 'Returns a JSON array of media entries with their properties and URLs.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'model_type' => $schema->string()->description('Filter by the model class the media belongs to (e.g. "App\\\\Models\\\\Product").'),
            'model_id' => $schema->integer()->description('Filter by the model ID the media belongs to.'),
            'collection_name' => $schema->string()->description('Filter by collection name (e.g. "images", "documents", "downloads").'),
            'mime_type' => $schema->string()->description('Filter by mime type prefix (e.g. "image", "video", "application/pdf").'),
            'disk' => $schema->string()->description('Filter by storage disk (e.g. "public", "s3").'),
            'file_name' => $schema->string()->description('Search for media where the file name contains this text.'),
            'from' => $schema->string()->description('Filter media uploaded from this date onward (Y-m-d format).'),
            'to' => $schema->string()->description('Filter media uploaded up to and including this date (Y-m-d format).'),
            'order_by' => $schema->string()
                ->enum(['created_at', 'size', 'file_name', 'order_column'])
                ->description('Column to order results by. Defaults to "created_at".'),
            'order_direction' => $schema->string()
                ->enum(['asc', 'desc'])
                ->description('Sort direction. Defaults to "desc".'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Maximum number of results to return. Defaults to 25.'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $query = Media::query();

        if ($request['model_type'] ?? null) {
            $query->where('model_type', $request['model_type']);
        }

        if ($request['model_id'] ?? null) {
            $query->where('model_id', $request['model_id']);
        }

        if ($request['collection_name'] ?? null) {
            $query->where('collection_name', $request['collection_name']);
        }

        if ($request['mime_type'] ?? null) {
            $query->where('mime_type', 'like', $request['mime_type'] . '%');
        }

        if ($request['disk'] ?? null) {
            $query->where('disk', $request['disk']);
        }

        if ($request['file_name'] ?? null) {
            $query->where('file_name', 'like', '%' . $request['file_name'] . '%');
        }

        if ($request['from'] ?? null) {
            $query->where('created_at', '>=', $request['from']);
        }

        if ($request['to'] ?? null) {
            $query->where('created_at', '<=', $request['to'] . ' 23:59:59');
        }

        $orderBy = $request['order_by'] ?? 'created_at';
        $orderDirection = $request['order_direction'] ?? 'desc';
        $query->orderBy($orderBy, $orderDirection);

        $limit = $request['limit'] ?? 25;

        $media = $query->limit($limit)->get();

        return $media->map(fn (Media $item): array => [
            'id' => $item->id,
            'model' => $item->model_type ? "{$item->model_type}#{$item->model_id}" : null,
            'collection_name' => $item->collection_name,
            'name' => $item->name,
            'file_name' => $item->file_name,
            'mime_type' => $item->mime_type,
            'disk' => $item->disk,
            'size' => $item->size,
            'human_readable_size' => $item->human_readable_size,
            'custom_properties' => $item->custom_properties,
            'url' => $item->getUrl(),
            'created_at' => $item->created_at?->toIso8601String(),
        ])->toJson(JSON_PRETTY_PRINT);
    }
}

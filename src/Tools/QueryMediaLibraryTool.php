<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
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
        $data = $request->toArray();

        $media = Media::query()
            ->when(Arr::get($data, 'model_type'), fn ($query, $modelType) => $query->where('model_type', $modelType))
            ->when(Arr::get($data, 'model_id'), fn ($query, $modelId) => $query->where('model_id', $modelId))
            ->when(Arr::get($data, 'collection_name'), fn ($query, $collection) => $query->where('collection_name', $collection))
            ->when(Arr::get($data, 'mime_type'), fn ($query, $mimeType) => $query->where('mime_type', 'like', $mimeType . '%'))
            ->when(Arr::get($data, 'disk'), fn ($query, $disk) => $query->where('disk', $disk))
            ->when(Arr::get($data, 'file_name'), fn ($query, $fileName) => $query->where('file_name', 'like', '%' . $fileName . '%'))
            ->when(Arr::get($data, 'from'), fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when(Arr::get($data, 'to'), fn ($query, $to) => $query->where('created_at', '<=', $to . ' 23:59:59'))
            ->orderBy(Arr::get($data, 'order_by', 'created_at'), Arr::get($data, 'order_direction', 'desc'))
            ->limit(Arr::get($data, 'limit', 25))
            ->get();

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

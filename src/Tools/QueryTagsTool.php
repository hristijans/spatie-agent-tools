<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Spatie\Tags\Tag;
use Stringable;

class QueryTagsTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Query tags managed by spatie/laravel-tags. '
            . 'List all tags, filter by type, search by name, find which models use a tag, '
            . 'or list tags attached to a specific model. '
            . 'Returns a JSON array of tag entries with their properties.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->enum(['list_tags', 'search_tags', 'list_types', 'model_tags', 'tagged_models'])
                ->description('The query action to perform.')
                ->required(),
            'type' => $schema->string()->description('Filter tags by type (e.g. "category", "color", "skill").'),
            'search' => $schema->string()->description('Search for tags where the name contains this text. Used with "search_tags" action.'),
            'model_type' => $schema->string()->description('The model class (e.g. "App\\\\Models\\\\Post"). Used with "model_tags" and "tagged_models" actions.'),
            'model_id' => $schema->integer()->description('The model ID. Used with "model_tags" action.'),
            'tag_name' => $schema->string()->description('The tag name to look up. Used with "tagged_models" action.'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Maximum number of results to return. Defaults to 25.'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $data = $request->toArray();

        return match (Arr::get($data, 'action')) {
            'list_tags' => $this->listTags($data),
            'search_tags' => $this->searchTags($data),
            'list_types' => $this->listTypes(),
            'model_tags' => $this->modelTags($data),
            'tagged_models' => $this->taggedModels($data),
        };
    }

    private function listTags(array $data): string
    {
        $tags = Tag::query()
            ->ordered()
            ->when(Arr::get($data, 'type'), fn ($query, $type) => $query->withType($type))
            ->limit(Arr::get($data, 'limit', 25))
            ->get();

        return $this->formatTags($tags);
    }

    private function searchTags(array $data): string
    {
        $tags = Tag::query()
            ->ordered()
            ->when(Arr::get($data, 'search'), fn ($query, $search) => $query->containing($search))
            ->when(Arr::get($data, 'type'), fn ($query, $type) => $query->withType($type))
            ->limit(Arr::get($data, 'limit', 25))
            ->get();

        return $this->formatTags($tags);
    }

    private function listTypes(): string
    {
        $types = Tag::query()
            ->whereNotNull('type')
            ->distinct()
            ->pluck('type')
            ->sort()
            ->values()
            ->all();

        return json_encode($types, JSON_PRETTY_PRINT);
    }

    private function modelTags(array $data): string
    {
        $modelClass = Arr::get($data, 'model_type');
        $model = $modelClass::findOrFail(Arr::get($data, 'model_id'));

        $tags = $model->tags
            ->when(Arr::get($data, 'type'), fn ($tags, $type) => $tags->where('type', $type));

        return $this->formatTags($tags);
    }

    private function taggedModels(array $data): string
    {
        $tag = Tag::findFromString(Arr::get($data, 'tag_name'), Arr::get($data, 'type'));

        if (! $tag) {
            return json_encode([], JSON_PRETTY_PRINT);
        }

        $models = $tag->morphedByMany(Arr::get($data, 'model_type'), 'taggable')
            ->limit(Arr::get($data, 'limit', 25))
            ->get();

        return $models->map(fn ($model): array => [
            'model_type' => $model->getMorphClass(),
            'model_id' => $model->getKey(),
        ])->values()->toJson(JSON_PRETTY_PRINT);
    }

    private function formatTags($tags): string
    {
        return collect($tags)->map(fn (Tag $tag): array => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'type' => $tag->type,
            'order_column' => $tag->order_column,
            'created_at' => $tag->created_at?->toIso8601String(),
        ])->values()->toJson(JSON_PRETTY_PRINT);
    }
}

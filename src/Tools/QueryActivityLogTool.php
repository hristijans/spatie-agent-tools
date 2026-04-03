<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Spatie\Activitylog\Models\Activity;
use Stringable;

class QueryActivityLogTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Query the activity log to retrieve recorded activities. '
            . 'Supports filtering by log name, causer, subject, description, and date range. '
            . 'Returns a JSON array of activity entries with their properties.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'log_name' => $schema->string()->description('Filter by log name (e.g. "default", "auth", "payment").'),
            'causer_type' => $schema->string()->description('Filter by causer model type (e.g. "App\\\\Models\\\\User").'),
            'causer_id' => $schema->integer()->description('Filter by causer model ID.'),
            'subject_type' => $schema->string()->description('Filter by subject model type (e.g. "App\\\\Models\\\\Order").'),
            'subject_id' => $schema->integer()->description('Filter by subject model ID.'),
            'description' => $schema->string()->description('Filter activities where description contains this text.'),
            'from' => $schema->string()->description('Filter activities from this date (Y-m-d format).'),
            'to' => $schema->string()->description('Filter activities up to this date (Y-m-d format).'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Maximum number of results to return. Defaults to 25.'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $data = $request->toArray();

        $activities = Activity::query()
            ->latest()
            ->when(Arr::get($data, 'log_name'), fn ($query, $logName) => $query->inLog($logName))
            ->when(Arr::get($data, 'causer_type'), fn ($query, $causerType) => $query->where('causer_type', $causerType))
            ->when(Arr::get($data, 'causer_id'), fn ($query, $causerId) => $query->where('causer_id', $causerId))
            ->when(Arr::get($data, 'subject_type'), fn ($query, $subjectType) => $query->where('subject_type', $subjectType))
            ->when(Arr::get($data, 'subject_id'), fn ($query, $subjectId) => $query->where('subject_id', $subjectId))
            ->when(Arr::get($data, 'description'), fn ($query, $description) => $query->where('description', 'like', '%' . $description . '%'))
            ->when(Arr::get($data, 'from'), fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when(Arr::get($data, 'to'), fn ($query, $to) => $query->where('created_at', '<=', $to . ' 23:59:59'))
            ->limit(Arr::get($data, 'limit', 25))
            ->get();

        return $activities->map(fn (Activity $activity): array => [
            'id' => $activity->id,
            'log_name' => $activity->log_name,
            'description' => $activity->description,
            'causer' => $activity->causer_type ? "{$activity->causer_type}#{$activity->causer_id}" : null,
            'subject' => $activity->subject_type ? "{$activity->subject_type}#{$activity->subject_id}" : null,
            'properties' => $activity->properties->toArray(),
            'created_at' => $activity->created_at->toIso8601String(),
        ])->toJson(JSON_PRETTY_PRINT);
    }
}

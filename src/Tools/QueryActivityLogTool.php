<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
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
        $query = Activity::query()->latest();

        if ($request['log_name'] ?? null) {
            $query->inLog($request['log_name']);
        }

        if ($request['causer_type'] ?? null) {
            $query->where('causer_type', $request['causer_type']);
        }

        if ($request['causer_id'] ?? null) {
            $query->where('causer_id', $request['causer_id']);
        }

        if ($request['subject_type'] ?? null) {
            $query->where('subject_type', $request['subject_type']);
        }

        if ($request['subject_id'] ?? null) {
            $query->where('subject_id', $request['subject_id']);
        }

        if ($request['description'] ?? null) {
            $query->where('description', 'like', '%' . $request['description'] . '%');
        }

        if ($request['from'] ?? null) {
            $query->where('created_at', '>=', $request['from']);
        }

        if ($request['to'] ?? null) {
            $query->where('created_at', '<=', $request['to'] . ' 23:59:59');
        }

        $limit = $request['limit'] ?? 25;

        $activities = $query->limit($limit)->get();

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

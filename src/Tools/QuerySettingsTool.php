<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use ReflectionProperty;
use Spatie\LaravelSettings\Settings;
use Spatie\LaravelSettings\SettingsContainer;
use Stringable;

class QuerySettingsTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Query application settings managed by spatie/laravel-settings. '
            . 'List all registered settings groups, read all values from a group, '
            . 'read a specific property, or check which properties are locked. '
            . 'Returns a JSON object with the requested settings data.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->enum(['list_groups', 'get_settings', 'get_property', 'locked_properties'])
                ->description('The query action to perform.')
                ->required(),
            'settings_class' => $schema->string()->description('The fully qualified settings class name (e.g. "App\\\\Settings\\\\GeneralSettings"). Required for all actions except "list_groups".'),
            'property' => $schema->string()->description('The property name to read. Required for "get_property" action.'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $data = $request->toArray();

        return match (Arr::get($data, 'action')) {
            'list_groups' => $this->listGroups(),
            'get_settings' => $this->getSettings($data),
            'get_property' => $this->getProperty($data),
            'locked_properties' => $this->lockedProperties($data),
        };
    }

    private function listGroups(): string
    {
        $container = app(SettingsContainer::class);
        $classes = $container->getSettingClasses();

        $groups = $classes->map(function (string $class): array {
            /** @var class-string<Settings> $class */
            $properties = collect(
                (new \ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC)
            )->map(fn (ReflectionProperty $prop): string => $prop->getName())->values()->all();

            return [
                'class' => $class,
                'group' => $class::group(),
                'properties' => $properties,
            ];
        })->values()->all();

        return json_encode($groups, JSON_PRETTY_PRINT);
    }

    private function getSettings(array $data): string
    {
        $settingsClass = Arr::get($data, 'settings_class');

        /** @var Settings $settings */
        $settings = app($settingsClass);

        return json_encode([
            'class' => $settingsClass,
            'group' => $settingsClass::group(),
            'values' => $settings->toArray(),
            'locked' => $settings->getLockedProperties(),
        ], JSON_PRETTY_PRINT);
    }

    private function getProperty(array $data): string
    {
        $settingsClass = Arr::get($data, 'settings_class');
        $property = Arr::get($data, 'property');

        /** @var Settings $settings */
        $settings = app($settingsClass);

        return json_encode([
            'class' => $settingsClass,
            'group' => $settingsClass::group(),
            'property' => $property,
            'value' => $settings->{$property},
            'locked' => $settings->isLocked($property),
        ], JSON_PRETTY_PRINT);
    }

    private function lockedProperties(array $data): string
    {
        $settingsClass = Arr::get($data, 'settings_class');

        /** @var Settings $settings */
        $settings = app($settingsClass);

        return json_encode([
            'class' => $settingsClass,
            'group' => $settingsClass::group(),
            'locked' => $settings->getLockedProperties(),
        ], JSON_PRETTY_PRINT);
    }
}

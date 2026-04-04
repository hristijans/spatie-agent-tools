<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class QueryTranslatableTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Query translations on models using spatie/laravel-translatable. '
            . 'Retrieve translations for a specific model, check which locales are available, '
            . 'list translatable attributes, or find models that have translations in a given locale. '
            . 'Returns a JSON object with the requested translation data.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->enum(['get_translations', 'get_translation', 'translated_locales', 'translatable_attributes', 'missing_translations', 'models_with_locale'])
                ->description('The query action to perform.')
                ->required(),
            'model_type' => $schema->string()->description('The model class (e.g. "App\\\\Models\\\\Post"). Required for all actions.'),
            'model_id' => $schema->integer()->description('The model ID. Required for "get_translations", "get_translation", "translated_locales", and "missing_translations" actions.'),
            'attribute' => $schema->string()->description('The translatable attribute name (e.g. "name", "description"). Used with "get_translations", "get_translation", and "models_with_locale" actions.'),
            'locale' => $schema->string()->description('The locale code (e.g. "en", "nl", "de"). Required for "get_translation" and "models_with_locale" actions. Used with "missing_translations" to check a specific locale.'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Maximum number of results to return. Defaults to 25. Used with "models_with_locale" action.'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $data = $request->toArray();

        return match (Arr::get($data, 'action')) {
            'get_translations' => $this->getTranslations($data),
            'get_translation' => $this->getTranslation($data),
            'translated_locales' => $this->translatedLocales($data),
            'translatable_attributes' => $this->translatableAttributes($data),
            'missing_translations' => $this->missingTranslations($data),
            'models_with_locale' => $this->modelsWithLocale($data),
        };
    }

    private function getTranslations(array $data): string
    {
        $model = $this->resolveModel($data);
        $attribute = Arr::get($data, 'attribute');

        $translations = $attribute
            ? $model->getTranslations($attribute)
            : $model->getTranslations();

        return json_encode([
            'model' => "{$data['model_type']}#{$data['model_id']}",
            'translations' => $translations,
        ], JSON_PRETTY_PRINT);
    }

    private function getTranslation(array $data): string
    {
        $model = $this->resolveModel($data);

        return json_encode([
            'model' => "{$data['model_type']}#{$data['model_id']}",
            'attribute' => $data['attribute'],
            'locale' => $data['locale'],
            'value' => $model->getTranslation($data['attribute'], $data['locale'], false),
            'value_with_fallback' => $model->getTranslation($data['attribute'], $data['locale'], true),
        ], JSON_PRETTY_PRINT);
    }

    private function translatedLocales(array $data): string
    {
        $model = $this->resolveModel($data);
        $attribute = Arr::get($data, 'attribute');

        if ($attribute) {
            return json_encode([
                'model' => "{$data['model_type']}#{$data['model_id']}",
                'attribute' => $attribute,
                'locales' => $model->getTranslatedLocales($attribute),
            ], JSON_PRETTY_PRINT);
        }

        $locales = [];

        foreach ($model->getTranslatableAttributes() as $attr) {
            $locales[$attr] = $model->getTranslatedLocales($attr);
        }

        return json_encode([
            'model' => "{$data['model_type']}#{$data['model_id']}",
            'locales_per_attribute' => $locales,
        ], JSON_PRETTY_PRINT);
    }

    private function translatableAttributes(array $data): string
    {
        $modelClass = Arr::get($data, 'model_type');
        $model = new $modelClass;

        return json_encode([
            'model_type' => $data['model_type'],
            'translatable_attributes' => $model->getTranslatableAttributes(),
        ], JSON_PRETTY_PRINT);
    }

    private function missingTranslations(array $data): string
    {
        $model = $this->resolveModel($data);
        $locale = Arr::get($data, 'locale');
        $missing = [];

        foreach ($model->getTranslatableAttributes() as $attribute) {
            $translatedLocales = $model->getTranslatedLocales($attribute);

            if ($locale) {
                if (! in_array($locale, $translatedLocales)) {
                    $missing[$attribute] = [$locale];
                }
            } else {
                $allLocales = $model->locales();
                $missingForAttribute = array_values(array_diff($allLocales, $translatedLocales));

                if (count($missingForAttribute) > 0) {
                    $missing[$attribute] = $missingForAttribute;
                }
            }
        }

        return json_encode([
            'model' => "{$data['model_type']}#{$data['model_id']}",
            'missing_translations' => $missing,
        ], JSON_PRETTY_PRINT);
    }

    private function modelsWithLocale(array $data): string
    {
        $modelClass = Arr::get($data, 'model_type');
        $locale = Arr::get($data, 'locale');
        $attribute = Arr::get($data, 'attribute');

        $models = $modelClass::query()
            ->whereLocale($attribute, $locale)
            ->limit(Arr::get($data, 'limit', 25))
            ->get();

        return $models->map(fn ($model): array => [
            'model_type' => $model->getMorphClass(),
            'model_id' => $model->getKey(),
            'value' => $model->getTranslation($attribute, $locale, false),
        ])->values()->toJson(JSON_PRETTY_PRINT);
    }

    private function resolveModel(array $data): mixed
    {
        $modelClass = Arr::get($data, 'model_type');

        return $modelClass::findOrFail(Arr::get($data, 'model_id'));
    }
}

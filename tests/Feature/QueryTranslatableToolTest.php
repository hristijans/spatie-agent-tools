<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests\Feature;

use Hristijans\SpatieAgentTools\Tests\TestCase;
use Hristijans\SpatieAgentTools\Tests\TranslatableTestModel;
use Hristijans\SpatieAgentTools\Tools\QueryTranslatableTool;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Tools\Request;

class QueryTranslatableToolTest extends TestCase
{
    private QueryTranslatableTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tool = new QueryTranslatableTool;
    }

    public function test_it_returns_a_description(): void
    {
        $this->assertNotEmpty($this->tool->description());
    }

    public function test_it_defines_a_schema(): void
    {
        $schema = $this->tool->schema(new JsonSchemaTypeFactory);

        $this->assertArrayHasKey('action', $schema);
        $this->assertArrayHasKey('model_type', $schema);
        $this->assertArrayHasKey('model_id', $schema);
        $this->assertArrayHasKey('attribute', $schema);
        $this->assertArrayHasKey('locale', $schema);
        $this->assertArrayHasKey('limit', $schema);
    }

    public function test_it_gets_all_translations_for_a_model(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo'],
            'description' => ['en' => 'A greeting'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'get_translations',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame(['en' => 'Hello', 'nl' => 'Hallo'], $decoded['translations']['name']);
        $this->assertSame(['en' => 'A greeting'], $decoded['translations']['description']);
    }

    public function test_it_gets_translations_for_a_single_attribute(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo'],
            'description' => ['en' => 'A greeting'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'get_translations',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
            'attribute' => 'name',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame(['en' => 'Hello', 'nl' => 'Hallo'], $decoded['translations']);
    }

    public function test_it_gets_a_single_translation(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'get_translation',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
            'attribute' => 'name',
            'locale' => 'nl',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('name', $decoded['attribute']);
        $this->assertSame('nl', $decoded['locale']);
        $this->assertSame('Hallo', $decoded['value']);
    }

    public function test_it_returns_null_for_missing_translation_without_fallback(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'get_translation',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
            'attribute' => 'name',
            'locale' => 'fr',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('fr', $decoded['locale']);
        $this->assertEmpty($decoded['value']);
    }

    public function test_it_returns_translated_locales_for_all_attributes(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo', 'de' => 'Hallo'],
            'description' => ['en' => 'A greeting'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'translated_locales',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertArrayHasKey('locales_per_attribute', $decoded);
        $this->assertEqualsCanonicalizing(['en', 'nl', 'de'], $decoded['locales_per_attribute']['name']);
        $this->assertSame(['en'], $decoded['locales_per_attribute']['description']);
    }

    public function test_it_returns_translated_locales_for_a_single_attribute(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'translated_locales',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
            'attribute' => 'name',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('name', $decoded['attribute']);
        $this->assertEqualsCanonicalizing(['en', 'nl'], $decoded['locales']);
    }

    public function test_it_returns_translatable_attributes(): void
    {
        $result = $this->tool->handle(new Request([
            'action' => 'translatable_attributes',
            'model_type' => TranslatableTestModel::class,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame(['name', 'description'], $decoded['translatable_attributes']);
    }

    public function test_it_finds_missing_translations(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo'],
            'description' => ['en' => 'A greeting'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'missing_translations',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertArrayHasKey('description', $decoded['missing_translations']);
        $this->assertContains('nl', $decoded['missing_translations']['description']);
    }

    public function test_it_finds_missing_translations_for_a_specific_locale(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello', 'nl' => 'Hallo'],
            'description' => ['en' => 'A greeting'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'missing_translations',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
            'locale' => 'nl',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertArrayHasKey('description', $decoded['missing_translations']);
        $this->assertContains('nl', $decoded['missing_translations']['description']);
        $this->assertArrayNotHasKey('name', $decoded['missing_translations']);
    }

    public function test_it_returns_empty_missing_translations_when_fully_translated(): void
    {
        $model = TranslatableTestModel::create([
            'name' => ['en' => 'Hello'],
            'description' => ['en' => 'A greeting'],
        ]);

        $result = $this->tool->handle(new Request([
            'action' => 'missing_translations',
            'model_type' => TranslatableTestModel::class,
            'model_id' => $model->id,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertEmpty($decoded['missing_translations']);
    }

    public function test_it_finds_models_with_a_specific_locale(): void
    {
        TranslatableTestModel::create(['name' => ['en' => 'Hello', 'nl' => 'Hallo']]);
        TranslatableTestModel::create(['name' => ['en' => 'World', 'nl' => 'Wereld']]);
        TranslatableTestModel::create(['name' => ['en' => 'English Only']]);

        $result = $this->tool->handle(new Request([
            'action' => 'models_with_locale',
            'model_type' => TranslatableTestModel::class,
            'attribute' => 'name',
            'locale' => 'nl',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
        $this->assertSame('Hallo', $decoded[0]['value']);
        $this->assertSame('Wereld', $decoded[1]['value']);
    }

    public function test_it_respects_the_limit_on_models_with_locale(): void
    {
        for ($i = 0; $i < 10; $i++) {
            TranslatableTestModel::create(['name' => ['en' => "Name {$i}", 'nl' => "Naam {$i}"]]);
        }

        $result = $this->tool->handle(new Request([
            'action' => 'models_with_locale',
            'model_type' => TranslatableTestModel::class,
            'attribute' => 'name',
            'locale' => 'nl',
            'limit' => 3,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(3, $decoded);
    }

    public function test_it_returns_empty_when_no_models_have_locale(): void
    {
        TranslatableTestModel::create(['name' => ['en' => 'English Only']]);

        $result = $this->tool->handle(new Request([
            'action' => 'models_with_locale',
            'model_type' => TranslatableTestModel::class,
            'attribute' => 'name',
            'locale' => 'nl',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }
}

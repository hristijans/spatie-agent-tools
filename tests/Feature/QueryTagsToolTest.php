<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests\Feature;

use Hristijans\SpatieAgentTools\Tests\TestCase;
use Hristijans\SpatieAgentTools\Tests\TestModel;
use Hristijans\SpatieAgentTools\Tools\QueryTagsTool;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Tools\Request;
use Spatie\Tags\Tag;

class QueryTagsToolTest extends TestCase
{
    private QueryTagsTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tool = new QueryTagsTool;
    }

    public function test_it_returns_a_description(): void
    {
        $this->assertNotEmpty($this->tool->description());
    }

    public function test_it_defines_a_schema(): void
    {
        $schema = $this->tool->schema(new JsonSchemaTypeFactory);

        $this->assertArrayHasKey('action', $schema);
        $this->assertArrayHasKey('type', $schema);
        $this->assertArrayHasKey('search', $schema);
        $this->assertArrayHasKey('model_type', $schema);
        $this->assertArrayHasKey('model_id', $schema);
        $this->assertArrayHasKey('tag_name', $schema);
        $this->assertArrayHasKey('limit', $schema);
    }

    public function test_it_lists_all_tags(): void
    {
        Tag::findOrCreate('laravel');
        Tag::findOrCreate('php');

        $result = $this->tool->handle(new Request(['action' => 'list_tags']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
        $this->assertSame('laravel', $decoded[0]['name']);
        $this->assertSame('php', $decoded[1]['name']);
    }

    public function test_it_lists_tags_filtered_by_type(): void
    {
        Tag::findOrCreate('red', 'color');
        Tag::findOrCreate('php', 'language');

        $result = $this->tool->handle(new Request([
            'action' => 'list_tags',
            'type' => 'color',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('red', $decoded[0]['name']);
        $this->assertSame('color', $decoded[0]['type']);
    }

    public function test_it_searches_tags_by_name(): void
    {
        Tag::findOrCreate('laravel');
        Tag::findOrCreate('laravel-tags');
        Tag::findOrCreate('php');

        $result = $this->tool->handle(new Request([
            'action' => 'search_tags',
            'search' => 'laravel',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
    }

    public function test_it_lists_all_tag_types(): void
    {
        Tag::findOrCreate('red', 'color');
        Tag::findOrCreate('blue', 'color');
        Tag::findOrCreate('php', 'language');
        Tag::findOrCreate('untyped');

        $result = $this->tool->handle(new Request(['action' => 'list_types']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
        $this->assertContains('color', $decoded);
        $this->assertContains('language', $decoded);
    }

    public function test_it_lists_tags_for_a_model(): void
    {
        $model = TestModel::create(['name' => 'Test']);
        $model->attachTags(['laravel', 'php']);

        $result = $this->tool->handle(new Request([
            'action' => 'model_tags',
            'model_type' => TestModel::class,
            'model_id' => $model->id,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
        $names = array_column($decoded, 'name');
        $this->assertContains('laravel', $names);
        $this->assertContains('php', $names);
    }

    public function test_it_finds_tagged_models(): void
    {
        $model1 = TestModel::create(['name' => 'Tagged']);
        $model2 = TestModel::create(['name' => 'Also Tagged']);
        $model3 = TestModel::create(['name' => 'Not Tagged']);

        $model1->attachTag('laravel');
        $model2->attachTag('laravel');

        $result = $this->tool->handle(new Request([
            'action' => 'tagged_models',
            'model_type' => TestModel::class,
            'tag_name' => 'laravel',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
    }

    public function test_it_respects_the_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            Tag::findOrCreate("tag-{$i}");
        }

        $result = $this->tool->handle(new Request([
            'action' => 'list_tags',
            'limit' => 3,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(3, $decoded);
    }

    public function test_it_returns_empty_array_when_no_tags(): void
    {
        $result = $this->tool->handle(new Request(['action' => 'list_tags']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }

    public function test_it_returns_empty_array_for_unknown_tag_in_tagged_models(): void
    {
        $result = $this->tool->handle(new Request([
            'action' => 'tagged_models',
            'model_type' => TestModel::class,
            'tag_name' => 'nonexistent',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }
}

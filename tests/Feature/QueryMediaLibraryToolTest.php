<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests\Feature;

use Hristijans\SpatieAgentTools\Tests\TestCase;
use Hristijans\SpatieAgentTools\Tools\QueryMediaLibraryTool;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Tools\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class QueryMediaLibraryToolTest extends TestCase
{
    private QueryMediaLibraryTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tool = new QueryMediaLibraryTool;
    }

    public function test_it_returns_a_description(): void
    {
        $this->assertNotEmpty($this->tool->description());
    }

    public function test_it_defines_a_schema(): void
    {
        $schema = $this->tool->schema(new JsonSchemaTypeFactory);

        $this->assertArrayHasKey('model_type', $schema);
        $this->assertArrayHasKey('model_id', $schema);
        $this->assertArrayHasKey('collection_name', $schema);
        $this->assertArrayHasKey('mime_type', $schema);
        $this->assertArrayHasKey('disk', $schema);
        $this->assertArrayHasKey('file_name', $schema);
        $this->assertArrayHasKey('from', $schema);
        $this->assertArrayHasKey('to', $schema);
        $this->assertArrayHasKey('order_by', $schema);
        $this->assertArrayHasKey('order_direction', $schema);
        $this->assertArrayHasKey('limit', $schema);
    }

    public function test_it_returns_media_as_json(): void
    {
        $this->createMedia(['name' => 'test-image', 'file_name' => 'test.jpg']);

        $result = $this->tool->handle(new Request([]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('test-image', $decoded[0]['name']);
        $this->assertSame('test.jpg', $decoded[0]['file_name']);
    }

    public function test_it_filters_by_collection_name(): void
    {
        $this->createMedia(['collection_name' => 'images', 'file_name' => 'photo.jpg']);
        $this->createMedia(['collection_name' => 'documents', 'file_name' => 'report.pdf']);

        $result = $this->tool->handle(new Request(['collection_name' => 'images']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('photo.jpg', $decoded[0]['file_name']);
    }

    public function test_it_filters_by_mime_type_prefix(): void
    {
        $this->createMedia(['mime_type' => 'image/jpeg', 'file_name' => 'photo.jpg']);
        $this->createMedia(['mime_type' => 'application/pdf', 'file_name' => 'doc.pdf']);

        $result = $this->tool->handle(new Request(['mime_type' => 'image']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('photo.jpg', $decoded[0]['file_name']);
    }

    public function test_it_filters_by_model_type_and_id(): void
    {
        $this->createMedia(['model_type' => 'App\\Models\\Product', 'model_id' => 1]);
        $this->createMedia(['model_type' => 'App\\Models\\Product', 'model_id' => 2]);
        $this->createMedia(['model_type' => 'App\\Models\\User', 'model_id' => 1]);

        $result = $this->tool->handle(new Request([
            'model_type' => 'App\\Models\\Product',
            'model_id' => 1,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('App\\Models\\Product#1', $decoded[0]['model']);
    }

    public function test_it_filters_by_disk(): void
    {
        $this->createMedia(['disk' => 'public', 'file_name' => 'local.jpg']);
        $this->createMedia(['disk' => 'local', 'file_name' => 'private.jpg']);

        $result = $this->tool->handle(new Request(['disk' => 'local']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('private.jpg', $decoded[0]['file_name']);
    }

    public function test_it_searches_by_file_name(): void
    {
        $this->createMedia(['file_name' => 'holiday-photo.jpg']);
        $this->createMedia(['file_name' => 'invoice-2024.pdf']);

        $result = $this->tool->handle(new Request(['file_name' => 'holiday']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('holiday-photo.jpg', $decoded[0]['file_name']);
    }

    public function test_it_respects_the_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->createMedia(['file_name' => "file-{$i}.jpg"]);
        }

        $result = $this->tool->handle(new Request(['limit' => 3]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(3, $decoded);
    }

    public function test_it_orders_by_size_ascending(): void
    {
        $this->createMedia(['file_name' => 'large.jpg', 'size' => 5000]);
        $this->createMedia(['file_name' => 'small.jpg', 'size' => 100]);

        $result = $this->tool->handle(new Request([
            'order_by' => 'size',
            'order_direction' => 'asc',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('small.jpg', $decoded[0]['file_name']);
        $this->assertSame('large.jpg', $decoded[1]['file_name']);
    }

    public function test_it_returns_empty_array_when_no_media(): void
    {
        $result = $this->tool->handle(new Request([]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }

    private function createMedia(array $attributes = []): Media
    {
        return Media::create(array_merge([
            'model_type' => 'App\\Models\\User',
            'model_id' => 1,
            'collection_name' => 'default',
            'name' => 'test',
            'file_name' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1024,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ], $attributes));
    }
}

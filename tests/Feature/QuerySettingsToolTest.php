<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests\Feature;

use Hristijans\SpatieAgentTools\Tests\TestCase;
use Hristijans\SpatieAgentTools\Tests\TestSettings;
use Hristijans\SpatieAgentTools\Tools\QuerySettingsTool;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Tools\Request;
use Spatie\LaravelSettings\SettingsContainer;

class QuerySettingsToolTest extends TestCase
{
    private QuerySettingsTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tool = new QuerySettingsTool;

        app(SettingsContainer::class)->clearCache();

        $this->seedSettings();
    }

    public function test_it_returns_a_description(): void
    {
        $this->assertNotEmpty($this->tool->description());
    }

    public function test_it_defines_a_schema(): void
    {
        $schema = $this->tool->schema(new JsonSchemaTypeFactory);

        $this->assertArrayHasKey('action', $schema);
        $this->assertArrayHasKey('settings_class', $schema);
        $this->assertArrayHasKey('property', $schema);
    }

    public function test_it_lists_all_settings_groups(): void
    {
        $result = $this->tool->handle(new Request(['action' => 'list_groups']));
        $decoded = json_decode((string) $result, true);

        $this->assertNotEmpty($decoded);

        $testGroup = collect($decoded)->firstWhere('class', TestSettings::class);

        $this->assertNotNull($testGroup);
        $this->assertSame('test', $testGroup['group']);
        $this->assertContains('site_name', $testGroup['properties']);
        $this->assertContains('site_url', $testGroup['properties']);
        $this->assertContains('active', $testGroup['properties']);
    }

    public function test_it_gets_all_settings_for_a_group(): void
    {
        $result = $this->tool->handle(new Request([
            'action' => 'get_settings',
            'settings_class' => TestSettings::class,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame(TestSettings::class, $decoded['class']);
        $this->assertSame('test', $decoded['group']);
        $this->assertSame('Test App', $decoded['values']['site_name']);
        $this->assertSame('https://test.example.com', $decoded['values']['site_url']);
        $this->assertTrue($decoded['values']['active']);
    }

    public function test_it_gets_a_single_property(): void
    {
        $result = $this->tool->handle(new Request([
            'action' => 'get_property',
            'settings_class' => TestSettings::class,
            'property' => 'site_name',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('site_name', $decoded['property']);
        $this->assertSame('Test App', $decoded['value']);
        $this->assertFalse($decoded['locked']);
    }

    public function test_it_returns_locked_status_for_a_property(): void
    {
        DB::table('settings')
            ->where('group', 'test')
            ->where('name', 'site_url')
            ->update(['locked' => true]);

        $result = $this->tool->handle(new Request([
            'action' => 'get_property',
            'settings_class' => TestSettings::class,
            'property' => 'site_url',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertTrue($decoded['locked']);
    }

    public function test_it_returns_locked_properties(): void
    {
        DB::table('settings')
            ->where('group', 'test')
            ->where('name', 'site_url')
            ->update(['locked' => true]);

        $result = $this->tool->handle(new Request([
            'action' => 'locked_properties',
            'settings_class' => TestSettings::class,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('test', $decoded['group']);
        $this->assertContains('site_url', $decoded['locked']);
    }

    public function test_it_returns_empty_locked_when_none_are_locked(): void
    {
        $result = $this->tool->handle(new Request([
            'action' => 'locked_properties',
            'settings_class' => TestSettings::class,
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertEmpty($decoded['locked']);
    }

    private function seedSettings(): void
    {
        DB::table('settings')->insert([
            ['group' => 'test', 'name' => 'site_name', 'payload' => json_encode('Test App'), 'locked' => false],
            ['group' => 'test', 'name' => 'site_url', 'payload' => json_encode('https://test.example.com'), 'locked' => false],
            ['group' => 'test', 'name' => 'active', 'payload' => json_encode(true), 'locked' => false],
        ]);
    }
}

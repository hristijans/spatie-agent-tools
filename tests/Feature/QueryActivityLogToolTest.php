<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests\Feature;

use Hristijans\SpatieAgentTools\Tests\TestCase;
use Hristijans\SpatieAgentTools\Tools\QueryActivityLogTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;
use Spatie\Activitylog\Models\Activity;

class QueryActivityLogToolTest extends TestCase
{
    use RefreshDatabase;

    private QueryActivityLogTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tool = new QueryActivityLogTool;
    }

    public function test_it_returns_a_description(): void
    {
        $this->assertNotEmpty($this->tool->description());
    }

    public function test_it_defines_a_schema(): void
    {
        $schema = $this->tool->schema(new \Illuminate\Support\JsonSchema);

        $this->assertArrayHasKey('log_name', $schema);
        $this->assertArrayHasKey('causer_type', $schema);
        $this->assertArrayHasKey('causer_id', $schema);
        $this->assertArrayHasKey('subject_type', $schema);
        $this->assertArrayHasKey('subject_id', $schema);
        $this->assertArrayHasKey('description', $schema);
        $this->assertArrayHasKey('from', $schema);
        $this->assertArrayHasKey('to', $schema);
        $this->assertArrayHasKey('limit', $schema);
    }

    public function test_it_returns_activities_as_json(): void
    {
        activity()->log('Test activity');

        $result = $this->tool->handle(new Request([]));

        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('Test activity', $decoded[0]['description']);
    }

    public function test_it_filters_by_log_name(): void
    {
        activity('auth')->log('Login');
        activity('payment')->log('Charged');

        $result = $this->tool->handle(new Request(['log_name' => 'auth']));

        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('Login', $decoded[0]['description']);
    }

    public function test_it_filters_by_description(): void
    {
        activity()->log('User logged in');
        activity()->log('Order created');

        $result = $this->tool->handle(new Request(['description' => 'logged']));

        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('User logged in', $decoded[0]['description']);
    }

    public function test_it_respects_the_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            activity()->log("Activity {$i}");
        }

        $result = $this->tool->handle(new Request(['limit' => 3]));

        $decoded = json_decode((string) $result, true);

        $this->assertCount(3, $decoded);
    }

    public function test_it_returns_empty_array_when_no_activities(): void
    {
        $result = $this->tool->handle(new Request([]));

        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }
}

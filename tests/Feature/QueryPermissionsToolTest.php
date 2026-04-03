<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tests\Feature;

use Hristijans\SpatieAgentTools\Tests\TestCase;
use Hristijans\SpatieAgentTools\Tools\QueryPermissionsTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class QueryPermissionsToolTest extends TestCase
{
    use RefreshDatabase;

    private QueryPermissionsTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tool = new QueryPermissionsTool;
    }

    public function test_it_returns_a_description(): void
    {
        $this->assertNotEmpty($this->tool->description());
    }

    public function test_it_defines_a_schema(): void
    {
        $schema = $this->tool->schema(new \Illuminate\Support\JsonSchema);

        $this->assertArrayHasKey('action', $schema);
        $this->assertArrayHasKey('role', $schema);
        $this->assertArrayHasKey('permission', $schema);
        $this->assertArrayHasKey('user_id', $schema);
        $this->assertArrayHasKey('guard_name', $schema);
    }

    public function test_it_lists_all_roles(): void
    {
        $role = Role::create(['name' => 'admin']);
        $permission = Permission::create(['name' => 'edit articles']);
        $role->givePermissionTo($permission);

        $result = $this->tool->handle(new Request(['action' => 'list_roles']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('admin', $decoded[0]['name']);
        $this->assertContains('edit articles', $decoded[0]['permissions']);
    }

    public function test_it_lists_all_permissions(): void
    {
        Permission::create(['name' => 'edit articles']);
        Permission::create(['name' => 'delete articles']);

        $result = $this->tool->handle(new Request(['action' => 'list_permissions']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(2, $decoded);
        $this->assertSame('edit articles', $decoded[0]['name']);
        $this->assertSame('delete articles', $decoded[1]['name']);
    }

    public function test_it_returns_permissions_for_a_role(): void
    {
        $role = Role::create(['name' => 'writer']);
        $role->givePermissionTo(Permission::create(['name' => 'edit articles']));
        $role->givePermissionTo(Permission::create(['name' => 'publish articles']));

        $result = $this->tool->handle(new Request([
            'action' => 'role_permissions',
            'role' => 'writer',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('writer', $decoded['role']);
        $this->assertCount(2, $decoded['permissions']);
        $this->assertContains('edit articles', $decoded['permissions']);
        $this->assertContains('publish articles', $decoded['permissions']);
    }

    public function test_it_returns_roles_for_a_permission(): void
    {
        $permission = Permission::create(['name' => 'edit articles']);
        Role::create(['name' => 'admin'])->givePermissionTo($permission);
        Role::create(['name' => 'writer'])->givePermissionTo($permission);

        $result = $this->tool->handle(new Request([
            'action' => 'permission_roles',
            'permission' => 'edit articles',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertSame('edit articles', $decoded['permission']);
        $this->assertCount(2, $decoded['roles']);
        $this->assertContains('admin', $decoded['roles']);
        $this->assertContains('writer', $decoded['roles']);
    }

    public function test_it_filters_roles_by_guard(): void
    {
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'api-admin', 'guard_name' => 'api']);

        $result = $this->tool->handle(new Request([
            'action' => 'list_roles',
            'guard_name' => 'api',
        ]));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(1, $decoded);
        $this->assertSame('api-admin', $decoded[0]['name']);
    }

    public function test_it_returns_empty_roles_list(): void
    {
        $result = $this->tool->handle(new Request(['action' => 'list_roles']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }

    public function test_it_returns_empty_permissions_list(): void
    {
        $result = $this->tool->handle(new Request(['action' => 'list_permissions']));
        $decoded = json_decode((string) $result, true);

        $this->assertCount(0, $decoded);
    }
}

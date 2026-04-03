<?php

declare(strict_types=1);

namespace Hristijans\SpatieAgentTools\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Stringable;

class QueryPermissionsTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Query roles and permissions managed by spatie/laravel-permission. '
            . 'Retrieve all roles, all permissions, permissions for a specific role, '
            . 'roles for a specific permission, or look up a specific user\'s roles and permissions. '
            . 'Returns a JSON object with the requested data.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->enum(['list_roles', 'list_permissions', 'role_permissions', 'permission_roles', 'user_permissions'])
                ->description('The query action to perform.')
                ->required(),
            'role' => $schema->string()->description('Role name. Required for "role_permissions" action.'),
            'permission' => $schema->string()->description('Permission name. Required for "permission_roles" action.'),
            'user_id' => $schema->integer()->description('User ID. Required for "user_permissions" action.'),
            'guard_name' => $schema->string()->description('Guard name to scope the query (e.g. "web", "api"). Defaults to the application default guard.'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        return match ($request['action']) {
            'list_roles' => $this->listRoles($request),
            'list_permissions' => $this->listPermissions($request),
            'role_permissions' => $this->rolePermissions($request),
            'permission_roles' => $this->permissionRoles($request),
            'user_permissions' => $this->userPermissions($request),
        };
    }

    private function listRoles(Request $request): string
    {
        $query = Role::query();

        if ($request['guard_name'] ?? null) {
            $query->where('guard_name', $request['guard_name']);
        }

        $roles = $query->with('permissions')->get();

        return $roles->map(fn (Role $role): array => [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ])->toJson(JSON_PRETTY_PRINT);
    }

    private function listPermissions(Request $request): string
    {
        $query = Permission::query();

        if ($request['guard_name'] ?? null) {
            $query->where('guard_name', $request['guard_name']);
        }

        $permissions = $query->get();

        return $permissions->map(fn (Permission $permission): array => [
            'id' => $permission->id,
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
        ])->toJson(JSON_PRETTY_PRINT);
    }

    private function rolePermissions(Request $request): string
    {
        $role = Role::findByName($request['role'], $request['guard_name'] ?? null);

        return json_encode([
            'role' => $role->name,
            'guard_name' => $role->guard_name,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ], JSON_PRETTY_PRINT);
    }

    private function permissionRoles(Request $request): string
    {
        $permission = Permission::findByName($request['permission'], $request['guard_name'] ?? null);

        return json_encode([
            'permission' => $permission->name,
            'guard_name' => $permission->guard_name,
            'roles' => $permission->roles->pluck('name')->values()->all(),
        ], JSON_PRETTY_PRINT);
    }

    private function userPermissions(Request $request): string
    {
        $userClass = config('permission.models.user', config('auth.providers.users.model'));
        $user = $userClass::findOrFail($request['user_id']);

        return json_encode([
            'user_id' => $user->getKey(),
            'roles' => $user->getRoleNames()->values()->all(),
            'direct_permissions' => $user->getDirectPermissions()->pluck('name')->values()->all(),
            'permissions_via_roles' => $user->getPermissionsViaRoles()->pluck('name')->values()->all(),
            'all_permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
        ], JSON_PRETTY_PRINT);
    }
}

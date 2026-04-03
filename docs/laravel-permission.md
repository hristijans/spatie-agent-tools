# Laravel Permission Tool

Gives your AI agent the ability to query roles and permissions managed by [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission).

## Requirements

```bash
composer require spatie/laravel-permission
```

Follow the [spatie/laravel-permission installation guide](https://spatie.be/docs/laravel-permission/v6/installation-laravel) to publish and run the migrations.

## Registration

```php
use Hristijans\SpatieAgentTools\Tools\QueryPermissionsTool;

public function tools(): iterable
{
    return [
        new QueryPermissionsTool,
    ];
}
```

## What the Agent Can Do

Once registered, the agent can answer questions like:

- "List all roles in the system"
- "What permissions does the admin role have?"
- "Which roles can edit articles?"
- "Show me all permissions for user 5"
- "What are the API guard roles?"

## Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `action` | `string` | **Yes** | The query to perform. One of: `list_roles`, `list_permissions`, `role_permissions`, `permission_roles`, `user_permissions`. |
| `role` | `string` | For `role_permissions` | The role name to look up. |
| `permission` | `string` | For `permission_roles` | The permission name to look up. |
| `user_id` | `integer` | For `user_permissions` | The user ID to look up. |
| `guard_name` | `string` | No | Scope the query to a specific guard (e.g. `"web"`, `"api"`). Defaults to the application default guard. |

## Actions

### `list_roles`

Returns all roles with their assigned permissions.

```json
[
    {
        "id": 1,
        "name": "admin",
        "guard_name": "web",
        "permissions": ["edit articles", "delete articles", "manage users"]
    },
    {
        "id": 2,
        "name": "writer",
        "guard_name": "web",
        "permissions": ["edit articles"]
    }
]
```

### `list_permissions`

Returns all permissions in the system.

```json
[
    {
        "id": 1,
        "name": "edit articles",
        "guard_name": "web"
    },
    {
        "id": 2,
        "name": "delete articles",
        "guard_name": "web"
    }
]
```

### `role_permissions`

Returns a single role and its permissions. Requires the `role` parameter.

```json
{
    "role": "admin",
    "guard_name": "web",
    "permissions": ["edit articles", "delete articles", "manage users"]
}
```

### `permission_roles`

Returns a single permission and which roles have it. Requires the `permission` parameter.

```json
{
    "permission": "edit articles",
    "guard_name": "web",
    "roles": ["admin", "writer"]
}
```

### `user_permissions`

Returns a full breakdown of a user's roles and permissions. Requires the `user_id` parameter.

```json
{
    "user_id": 1,
    "roles": ["admin"],
    "direct_permissions": ["publish articles"],
    "permissions_via_roles": ["edit articles", "delete articles", "manage users"],
    "all_permissions": ["publish articles", "edit articles", "delete articles", "manage users"]
}
```

The response separates:
- **direct_permissions** — permissions assigned directly to the user.
- **permissions_via_roles** — permissions inherited through the user's roles.
- **all_permissions** — the combined set of both.

## Examples

### List all roles scoped to the API guard

```
"Show me all API roles"
```

The agent calls the tool with:

```json
{
    "action": "list_roles",
    "guard_name": "api"
}
```

### Check what a role can do

```
"What can the editor role do?"
```

The agent calls the tool with:

```json
{
    "action": "role_permissions",
    "role": "editor"
}
```

### Find out who can delete articles

```
"Which roles have the delete articles permission?"
```

The agent calls the tool with:

```json
{
    "action": "permission_roles",
    "permission": "delete articles"
}
```

### Audit a specific user

```
"Show me all permissions for user 12"
```

The agent calls the tool with:

```json
{
    "action": "user_permissions",
    "user_id": 12
}
```

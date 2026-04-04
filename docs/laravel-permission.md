# Laravel Permission Tool

`QueryPermissionsTool` — gives your AI agent the ability to query roles and permissions managed by [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission).

---

## Requirements

This tool requires the `spatie/laravel-permission` package to be installed and configured in your application:

```bash
composer require spatie/laravel-permission
```

Follow the [spatie/laravel-permission installation guide](https://spatie.be/docs/laravel-permission/v6/installation-laravel) to publish and run the migrations.

## Registration

Add the tool to your agent's `tools()` method:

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

Once registered, the agent can answer natural language questions like:

- "List all roles in the system"
- "What permissions does the admin role have?"
- "Which roles can edit articles?"
- "Show me all permissions for user 5"
- "What are the API guard roles?"
- "Does the writer role have delete access?"

## How Parameters Are Passed

When the agent runs, the following happens internally:

1. **Schema registration** — Laravel AI SDK calls the tool's `schema()` method, wraps the result in an `ObjectSchema`, and sends it to the AI provider (OpenAI, Anthropic, etc.) as part of the tool definition.
2. **AI decides to call the tool** — Based on the user's natural language prompt (e.g. "What permissions does the admin role have?"), the AI model returns a tool call response containing a JSON object of arguments that match the schema (e.g. `{"action": "role_permissions", "role": "admin"}`).
3. **Request creation** — Laravel normalizes the returned arguments into an array and creates a `new Request($arguments)` instance.
4. **Tool execution** — Laravel calls `handle(Request $request)` on the tool. Inside `handle()`, the parameters are accessed via `$request->toArray()` or array access like `$request['action']`.

You never call the tool directly — the agent loop handles the entire cycle. The JSON examples below represent the arguments the AI model sends automatically.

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

Returns all roles with their assigned permissions. Optionally filtered by `guard_name`.

#### Example Response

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

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | `integer` | The role ID. |
| `name` | `string` | The role name. |
| `guard_name` | `string` | The guard this role belongs to. |
| `permissions` | `array` | List of permission names assigned to this role. |

---

### `list_permissions`

Returns all permissions in the system. Optionally filtered by `guard_name`.

#### Example Response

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

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | `integer` | The permission ID. |
| `name` | `string` | The permission name. |
| `guard_name` | `string` | The guard this permission belongs to. |

---

### `role_permissions`

Returns a single role and its permissions. Requires the `role` parameter.

#### Example Response

```json
{
    "role": "admin",
    "guard_name": "web",
    "permissions": ["edit articles", "delete articles", "manage users"]
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `role` | `string` | The role name. |
| `guard_name` | `string` | The guard this role belongs to. |
| `permissions` | `array` | List of permission names assigned to this role. |

---

### `permission_roles`

Returns a single permission and which roles have it. Requires the `permission` parameter.

#### Example Response

```json
{
    "permission": "edit articles",
    "guard_name": "web",
    "roles": ["admin", "writer"]
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `permission` | `string` | The permission name. |
| `guard_name` | `string` | The guard this permission belongs to. |
| `roles` | `array` | List of role names that have this permission. |

---

### `user_permissions`

Returns a full breakdown of a user's roles and permissions. Requires the `user_id` parameter.

#### Example Response

```json
{
    "user_id": 1,
    "roles": ["admin"],
    "direct_permissions": ["publish articles"],
    "permissions_via_roles": ["edit articles", "delete articles", "manage users"],
    "all_permissions": ["publish articles", "edit articles", "delete articles", "manage users"]
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `user_id` | `integer` | The user's ID. |
| `roles` | `array` | List of role names assigned to this user. |
| `direct_permissions` | `array` | Permissions assigned directly to the user (not through a role). |
| `permissions_via_roles` | `array` | Permissions inherited through the user's roles. |
| `all_permissions` | `array` | The combined set of direct and role-based permissions. |

## Examples

### List all roles

> "Show me all roles in the system"

```json
{
    "action": "list_roles"
}
```

### List all roles scoped to the API guard

> "Show me all API roles"

```json
{
    "action": "list_roles",
    "guard_name": "api"
}
```

### Check what a role can do

> "What can the editor role do?"

```json
{
    "action": "role_permissions",
    "role": "editor"
}
```

### Find out who can delete articles

> "Which roles have the delete articles permission?"

```json
{
    "action": "permission_roles",
    "permission": "delete articles"
}
```

### Audit a specific user

> "Show me all permissions for user 12"

```json
{
    "action": "user_permissions",
    "user_id": 12
}
```

<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Role::query()->where('guard_name', 'api')->with('permissions');

        if (! empty($filters['search'] ?? null)) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Role
    {
        return Role::with('permissions')->findOrFail($id);
    }

    public function create(array $data): Role
    {
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'api']);

        if (! empty($data['permissions'] ?? null)) {
            $role->syncPermissions($data['permissions']);
        }

        return $role->load('permissions');
    }

    public function update(Role $role, array $data): Role
    {
        $role->update(['name' => $data['name']]);

        return $role->fresh()->load('permissions');
    }

    public function syncPermissions(Role $role, array $permissions): Role
    {
        $role->syncPermissions($permissions);

        return $role->fresh()->load('permissions');
    }

    public function isInUse(Role $role): bool
    {
        return DB::table('model_has_roles')->where('role_id', $role->id)->exists();
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }
}

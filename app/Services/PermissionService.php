<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class PermissionService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Permission::query()->where('guard_name', 'api');

        if (! empty($filters['search'] ?? null)) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data): Permission
    {
        return Permission::create(['name' => $data['name'], 'guard_name' => 'api']);
    }

    public function isInUse(Permission $permission): bool
    {
        return DB::table('model_has_permissions')->where('permission_id', $permission->id)->exists()
            || DB::table('role_has_permissions')->where('permission_id', $permission->id)->exists();
    }

    public function delete(Permission $permission): void
    {
        $permission->delete();
    }
}

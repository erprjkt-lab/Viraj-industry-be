<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\RoleResource;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleController extends ApiController
{
    public function __construct(private RoleService $roleService)
    {
        $this->middleware('permission:read roles')->only(['index', 'show']);
        $this->middleware('permission:write roles')->only('store');
        $this->middleware('permission:modify roles')->only(['update', 'syncPermissions']);
        $this->middleware('permission:delete roles')->only('destroy');
    }

    public function index(Request $request)
    {
        $roles = $this->roleService->list($request->all());

        return $this->paginated('Roles retrieved', RoleResource::collection($roles), $roles);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', 'api')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'api')],
        ]);

        $role = $this->roleService->create($data);

        return $this->created('Role created', RoleResource::make($role));
    }

    public function show(Role $role)
    {
        $role = $this->roleService->find($role->id);

        return $this->success('Role retrieved', RoleResource::make($role));
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', 'api')->ignore($role->id)],
        ]);

        $role = $this->roleService->update($role, $data);

        return $this->success('Role updated', RoleResource::make($role));
    }

    public function syncPermissions(Request $request, Role $role)
    {
        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'api')],
        ]);

        $role = $this->roleService->syncPermissions($role, $data['permissions']);

        return $this->success('Role permissions updated', RoleResource::make($role));
    }

    public function destroy(Role $role)
    {
        if ($this->roleService->isInUse($role)) {
            return $this->conflict('Role is assigned to one or more employees and cannot be deleted');
        }

        $this->roleService->delete($role);

        return $this->success('Role deleted');
    }
}

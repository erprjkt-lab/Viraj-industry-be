<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PermissionResource;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionController extends ApiController
{
    public function __construct(private PermissionService $permissionService)
    {
        $this->middleware('permission:read permissions')->only(['index']);
        $this->middleware('permission:write permissions')->only(['store']);
        $this->middleware('permission:delete permissions')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $permissions = $this->permissionService->list($request->all());

        return $this->paginated('Permissions retrieved', PermissionResource::collection($permissions), $permissions);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->where('guard_name', 'api')],
        ]);

        $permission = $this->permissionService->create($data);

        return $this->created('Permission created', PermissionResource::make($permission));
    }

    public function destroy(Permission $permission)
    {
        if ($this->permissionService->isInUse($permission)) {
            return $this->conflict('Permission is assigned to a role, employee, or menu and cannot be deleted');
        }

        $this->permissionService->delete($permission);

        return $this->success('Permission deleted');
    }
}

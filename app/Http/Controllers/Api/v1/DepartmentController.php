<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use App\Services\DepartmentService;
use Illuminate\Http\Request;

class DepartmentController extends ApiController
{
    public function __construct(private DepartmentService $departmentService)
    {
        $this->middleware($this->lookupPermission('read departments', 'departments'))->only(['index', 'show']);
        $this->middleware('permission:write departments')->only(['store']);
        $this->middleware('permission:modify departments')->only(['update']);
        $this->middleware('permission:delete departments')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $departments = $this->departmentService->list($request->all());

        return $this->paginated('Departments retrieved', DepartmentResource::collection($departments), $departments);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $department = $this->departmentService->create($data);

        return $this->created('Department created', DepartmentResource::make($department));
    }

    public function show(Department $department)
    {
        $department = $this->departmentService->find($department->id);

        return $this->success('Department retrieved', DepartmentResource::make($department));
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $department = $this->departmentService->update($department, $data);

        return $this->success('Department updated', DepartmentResource::make($department));
    }

    public function destroy(Department $department)
    {
        if ($this->departmentService->isInUse($department)) {
            return $this->conflict('Department is assigned to one or more employees and cannot be deleted');
        }

        $this->departmentService->delete($department);

        return $this->success('Department deleted');
    }
}

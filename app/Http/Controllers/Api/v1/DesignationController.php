<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\DesignationResource;
use App\Models\Designation;
use App\Services\DesignationService;
use Illuminate\Http\Request;

class DesignationController extends ApiController
{
    public function __construct(private DesignationService $designationService)
    {
        $this->middleware($this->lookupPermission('read designations', 'designations'))->only(['index', 'show']);
        $this->middleware('permission:write designations')->only(['store']);
        $this->middleware('permission:modify designations')->only(['update']);
        $this->middleware('permission:delete designations')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $designations = $this->designationService->list($request->all());

        return $this->paginated('Designations retrieved', DesignationResource::collection($designations), $designations);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'description' => ['nullable', 'string'],
        ]);

        $designation = $this->designationService->create($data);

        return $this->created('Designation created', DesignationResource::make($designation));
    }

    public function show(Designation $designation)
    {
        $designation = $this->designationService->find($designation->id);

        return $this->success('Designation retrieved', DesignationResource::make($designation));
    }

    public function update(Request $request, Designation $designation)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $designation = $this->designationService->update($designation, $data);

        return $this->success('Designation updated', DesignationResource::make($designation));
    }

    public function destroy(Designation $designation)
    {
        if ($this->designationService->isInUse($designation)) {
            return $this->conflict('Designation is assigned to one or more employees and cannot be deleted');
        }

        $this->designationService->delete($designation);

        return $this->success('Designation deleted');
    }
}

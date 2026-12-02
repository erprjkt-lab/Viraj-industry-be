<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\InspectionParameterResource;
use App\Models\InspectionParameter;
use App\Models\ItemMaster;
use App\Services\InspectionParameterService;
use Illuminate\Http\Request;

class InspectionParameterController extends ApiController
{
    public function __construct(private InspectionParameterService $inspectionParameterService)
    {
        $this->middleware('permission:read inspection-parameters')->only(['index']);
        $this->middleware('permission:write inspection-parameters|write item-bom')->only(['store']);
        $this->middleware('permission:modify inspection-parameters')->only(['update']);
        $this->middleware('permission:delete inspection-parameters')->only(['destroy']);
    }

    public function index(Request $request, ItemMaster $item)
    {
        $filters = $request->only(['process_id', 'param_type', 'status']);
        $parameters = $this->inspectionParameterService->getParametersForItem($item->id, $filters);

        return $this->success('Inspection parameters retrieved', InspectionParameterResource::collection($parameters));
    }

    public function store(Request $request, ItemMaster $item)
    {
        $isRawMaterial = $item->item_type === ItemMaster::TYPE_RM;

        $data = $request->validate([
            'process_id' => [$isRawMaterial ? 'nullable' : 'required', 'integer', 'exists:processes,id'],
            'param_type' => ['required', 'integer', 'in:1,2'],
            'parameter' => ['required', 'string', 'max:255'],
            'specification' => ['required', 'string', 'max:255'],
            'min' => ['nullable', 'numeric'],
            'max' => ['nullable', 'numeric', 'gte:min'],
            'machine_tool' => ['nullable', 'string', 'max:255'],
            'instrument' => ['nullable', 'string', 'max:255'],
            'char_class' => ['nullable', 'string', 'max:50'],
            'size' => ['nullable', 'string', 'max:100'],
            'frequency' => ['nullable', 'numeric'],
            'freq_unit' => ['nullable', 'string', 'in:Hrs,Lot'],
            'reaction_plan' => ['nullable', 'string'],
            'control_method' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        if ($isRawMaterial && empty($data['control_method'])) {
            $data['control_method'] = 'IIR';
        }

        $parameter = $this->inspectionParameterService->createParameter($item->id, $data);

        return $this->created('Inspection parameter created', InspectionParameterResource::make($parameter));
    }

    public function update(Request $request, InspectionParameter $inspectionParameter)
    {
        $data = $request->validate([
            'process_id' => ['sometimes', 'integer', 'exists:processes,id'],
            'param_type' => ['sometimes', 'integer', 'in:1,2'],
            'parameter' => ['sometimes', 'string', 'max:255'],
            'specification' => ['sometimes', 'string', 'max:255'],
            'min' => ['sometimes', 'nullable', 'numeric'],
            'max' => ['sometimes', 'nullable', 'numeric'],
            'machine_tool' => ['sometimes', 'nullable', 'string', 'max:255'],
            'instrument' => ['sometimes', 'nullable', 'string', 'max:255'],
            'char_class' => ['sometimes', 'nullable', 'string', 'max:50'],
            'size' => ['sometimes', 'nullable', 'string', 'max:100'],
            'frequency' => ['sometimes', 'nullable', 'numeric'],
            'freq_unit' => ['sometimes', 'nullable', 'string', 'in:Hrs,Lot'],
            'reaction_plan' => ['sometimes', 'nullable', 'string'],
            'control_method' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ]);

        $parameter = $this->inspectionParameterService->updateParameter($inspectionParameter->id, $data);

        return $this->success('Inspection parameter updated', InspectionParameterResource::make($parameter));
    }

    public function destroy(InspectionParameter $inspectionParameter)
    {
        $this->inspectionParameterService->deleteParameter($inspectionParameter->id);

        return $this->success('Inspection parameter deleted');
    }
}

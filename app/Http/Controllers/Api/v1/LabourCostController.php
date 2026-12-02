<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\LabourCostResource;
use App\Models\LabourCost;
use App\Services\LabourCostService;
use Illuminate\Http\Request;

class LabourCostController extends ApiController
{
    public function __construct(private LabourCostService $labourCostService)
    {
        $this->middleware($this->lookupPermission('read labour-cost-per-kg', 'labour-cost-per-kg'))->only(['index', 'show']);
        $this->middleware('permission:write labour-cost-per-kg')->only(['store']);
        $this->middleware('permission:modify labour-cost-per-kg')->only(['update']);
        $this->middleware('permission:delete labour-cost-per-kg')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $labourCosts = $this->labourCostService->getLabourCosts(
            (int) $request->query('per_page', 15),
            $request->query('search'),
            $request->query('year') !== null ? (int) $request->query('year') : null,
            $request->query('month')
        );

        return $this->paginated('Labour costs retrieved', LabourCostResource::collection($labourCosts), $labourCosts);
    }

    public function show(LabourCost $labourCost)
    {
        $labourCost = $this->labourCostService->getLabourCostById($labourCost->id);

        return $this->success('Labour cost retrieved', LabourCostResource::make($labourCost));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'month' => ['required', 'string', 'max:50'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'total_casting' => ['required', 'numeric', 'min:0'],
            'total_salary' => ['required', 'numeric', 'min:0'],
        ]);

        $labourCost = $this->labourCostService->createLabourCost($data);

        return $this->created('Labour cost created', LabourCostResource::make($labourCost));
    }

    public function update(Request $request, LabourCost $labourCost)
    {
        $data = $request->validate([
            'entry_date' => ['sometimes', 'required', 'date'],
            'month' => ['sometimes', 'required', 'string', 'max:50'],
            'year' => ['sometimes', 'required', 'integer', 'min:2000', 'max:2100'],
            'total_casting' => ['sometimes', 'required', 'numeric', 'min:0'],
            'total_salary' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        $labourCost = $this->labourCostService->updateLabourCost($labourCost->id, $data);

        return $this->success('Labour cost updated', LabourCostResource::make($labourCost));
    }

    public function destroy(LabourCost $labourCost)
    {
        $this->labourCostService->deleteLabourCost($labourCost->id);

        return $this->success('Labour cost deleted');
    }
}

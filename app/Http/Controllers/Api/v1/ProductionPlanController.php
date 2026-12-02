<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ProductionPlanResource;
use App\Models\ProductionPlan;
use App\Services\ProductionPlanService;
use Illuminate\Http\Request;

class ProductionPlanController extends ApiController
{
    public function __construct(private ProductionPlanService $productionPlanService)
    {
        $this->middleware('permission:read production-plans')->only(['index', 'show']);
        $this->middleware('permission:write production-plans')->only(['store']);
        $this->middleware('permission:modify production-plans')->only(['update', 'updateStatus']);
        $this->middleware('permission:delete production-plans')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'item_id']);
        $plans = $this->productionPlanService->getPlans($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Production plans retrieved', ProductionPlanResource::collection($plans), $plans);
    }

    public function show(ProductionPlan $productionPlan)
    {
        $plan = $this->productionPlanService->getPlanById($productionPlan->id);

        return $this->success('Production plan retrieved', ProductionPlanResource::make($plan));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'plan_date' => ['required', 'date'],
            'sales_order_line_id' => ['nullable', 'integer'],
            'item_id' => ['required', 'integer', 'exists:item_master,id'],
            'planned_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $plan = $this->productionPlanService->createPlan($data);

        return $this->created('Production plan created', ProductionPlanResource::make($plan));
    }

    public function update(Request $request, ProductionPlan $productionPlan)
    {
        $data = $request->validate([
            'plan_date' => ['sometimes', 'date'],
            'sales_order_line_id' => ['sometimes', 'nullable', 'integer'],
            'item_id' => ['sometimes', 'integer', 'exists:item_master,id'],
            'planned_qty' => ['sometimes', 'numeric', 'gt:0'],
        ]);

        $plan = $this->productionPlanService->updatePlan($productionPlan->id, $data);

        return $this->success('Production plan updated', ProductionPlanResource::make($plan));
    }

    public function destroy(ProductionPlan $productionPlan)
    {
        $this->productionPlanService->deletePlan($productionPlan->id);

        return $this->success('Production plan deleted');
    }

    public function updateStatus(Request $request, ProductionPlan $productionPlan)
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:1,2,3'],
        ]);

        $plan = $this->productionPlanService->updateStatus($productionPlan->id, $data['status']);

        return $this->success('Production plan status updated', ProductionPlanResource::make($plan));
    }
}

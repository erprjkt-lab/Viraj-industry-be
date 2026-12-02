<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\StockAdjustmentResource;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\Request;

class StockAdjustmentController extends ApiController
{
    public function __construct(private StockAdjustmentService $stockAdjustmentService)
    {
        $this->middleware('permission:read stock-adjustments')->only(['index', 'show']);
        $this->middleware('permission:write stock-adjustments')->only(['store']);
        $this->middleware('permission:modify stock-adjustments')->only(['update']);
        $this->middleware('permission:delete stock-adjustments')->only(['destroy']);
        $this->middleware('permission:approve stock-adjustments')->only(['approve']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'location_id', 'from_date', 'to_date', 'search']);
        $stockAdjustments = $this->stockAdjustmentService->getAdjustments($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Stock adjustments retrieved', StockAdjustmentResource::collection($stockAdjustments), $stockAdjustments);
    }

    public function show(StockAdjustment $stockAdjustment)
    {
        $stockAdjustment = $this->stockAdjustmentService->getAdjustmentById($stockAdjustment->id);

        return $this->success('Stock adjustment retrieved', StockAdjustmentResource::make($stockAdjustment));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        $stockAdjustment = $this->stockAdjustmentService->createAdjustment($data);

        return $this->created('Stock adjustment created', StockAdjustmentResource::make($stockAdjustment));
    }

    public function update(Request $request, StockAdjustment $stockAdjustment)
    {
        $this->assertNotStale($stockAdjustment, $request->input('updated_at'));

        $data = $request->validate($this->rules(false));

        $stockAdjustment = $this->stockAdjustmentService->updateAdjustment($stockAdjustment->id, $data);

        return $this->success('Stock adjustment updated', StockAdjustmentResource::make($stockAdjustment));
    }

    public function destroy(StockAdjustment $stockAdjustment)
    {
        $this->stockAdjustmentService->deleteAdjustment($stockAdjustment->id);

        return $this->success('Stock adjustment deleted');
    }

    public function approve(StockAdjustment $stockAdjustment)
    {
        $stockAdjustment = $this->stockAdjustmentService->approve($stockAdjustment->id);

        return $this->success('Stock adjustment approved', StockAdjustmentResource::make($stockAdjustment));
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'adjustment_date' => [$presence, 'date'],
            'location_id' => [$presence, 'integer', 'exists:location_master,id'],
            'reason' => ['nullable', 'string', 'in:' . implode(',', StockAdjustment::REASONS)],
            'remarks' => ['nullable', 'string'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.batch_no' => ['nullable', 'string', 'max:50'],
            'items.*.heat_no' => ['nullable', 'string', 'max:50'],
            'items.*.serial_no' => ['nullable', 'string', 'max:50'],
            'items.*.physical_qty' => ['required', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string'],
        ];
    }
}

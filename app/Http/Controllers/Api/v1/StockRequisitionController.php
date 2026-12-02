<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\StockRequisitionResource;
use App\Models\StockRequisition;
use App\Services\StockRequisitionService;
use Illuminate\Http\Request;

class StockRequisitionController extends ApiController
{
    public function __construct(private StockRequisitionService $stockRequisitionService)
    {
        $this->middleware('permission:read stock-requisitions')->only(['index', 'show']);
        $this->middleware('permission:write stock-requisitions')->only(['store']);
        $this->middleware('permission:modify stock-requisitions')->only(['update', 'cancel', 'close']);
        $this->middleware('permission:delete stock-requisitions')->only(['destroy']);
        $this->middleware('permission:approve stock-requisitions')->only(['approve', 'reject']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'department_id', 'from_date', 'to_date', 'search']);
        $stockRequisitions = $this->stockRequisitionService->getRequisitions($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Stock requisitions retrieved', StockRequisitionResource::collection($stockRequisitions), $stockRequisitions);
    }

    public function show(StockRequisition $stockRequisition)
    {
        $stockRequisition = $this->stockRequisitionService->getRequisitionById($stockRequisition->id);

        return $this->success('Stock requisition retrieved', StockRequisitionResource::make($stockRequisition));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'requisition_date' => ['required', 'date'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'requested_by' => ['nullable', 'integer', 'exists:employees,id'],
            'priority' => ['nullable', 'string', 'in:' . implode(',', StockRequisition::PRIORITIES)],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.required_qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        $stockRequisition = $this->stockRequisitionService->createRequisition($data);

        return $this->created('Stock requisition created', StockRequisitionResource::make($stockRequisition));
    }

    public function update(Request $request, StockRequisition $stockRequisition)
    {
        $this->assertNotStale($stockRequisition, $request->input('updated_at'));

        $data = $request->validate([
            'requisition_date' => ['sometimes', 'required', 'date'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'requested_by' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
            'priority' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', StockRequisition::PRIORITIES)],
            'remarks' => ['sometimes', 'nullable', 'string'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.item_id' => ['required_with:items', 'integer', 'exists:item_master,id'],
            'items.*.required_qty' => ['required_with:items', 'numeric', 'min:0.001'],
            'items.*.uom_id' => ['required_with:items', 'integer', 'exists:uoms,id'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        $stockRequisition = $this->stockRequisitionService->updateRequisition($stockRequisition->id, $data);

        return $this->success('Stock requisition updated', StockRequisitionResource::make($stockRequisition));
    }

    public function destroy(StockRequisition $stockRequisition)
    {
        $this->stockRequisitionService->deleteRequisition($stockRequisition->id);

        return $this->success('Stock requisition deleted');
    }

    public function approve(StockRequisition $stockRequisition)
    {
        $stockRequisition = $this->stockRequisitionService->approve($stockRequisition->id);

        return $this->success('Stock requisition approved', StockRequisitionResource::make($stockRequisition));
    }

    public function reject(Request $request, StockRequisition $stockRequisition)
    {
        $data = $request->validate([
            'remarks' => ['nullable', 'string'],
        ]);

        $stockRequisition = $this->stockRequisitionService->reject($stockRequisition->id, $data['remarks'] ?? null);

        return $this->success('Stock requisition rejected', StockRequisitionResource::make($stockRequisition));
    }

    public function close(StockRequisition $stockRequisition)
    {
        $stockRequisition = $this->stockRequisitionService->close($stockRequisition->id);

        return $this->success('Stock requisition closed', StockRequisitionResource::make($stockRequisition));
    }

    public function cancel(Request $request, StockRequisition $stockRequisition)
    {
        $data = $request->validate([
            'remarks' => ['nullable', 'string'],
        ]);

        $stockRequisition = $this->stockRequisitionService->cancel($stockRequisition->id, $data['remarks'] ?? null);

        return $this->success('Stock requisition cancelled', StockRequisitionResource::make($stockRequisition));
    }
}

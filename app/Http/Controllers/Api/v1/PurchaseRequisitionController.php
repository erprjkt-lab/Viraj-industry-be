<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseRequisitionResource;
use App\Models\PurchaseRequisition;
use App\Services\PurchaseRequisitionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PurchaseRequisitionController extends ApiController
{
    public function __construct(private PurchaseRequisitionService $purchaseRequisitionService)
    {
        $this->middleware('permission:read purchase-requisitions')->only(['index', 'counts', 'show', 'pdf']);
        $this->middleware('permission:write purchase-requisitions')->only(['store']);
        $this->middleware('permission:modify purchase-requisitions')->only(['update', 'cancel', 'close']);
        $this->middleware('permission:delete purchase-requisitions')->only(['destroy']);
        $this->middleware('permission:approve purchase-requisitions')->only(['approve', 'reject']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'display_status', 'department_id', 'from_date', 'to_date', 'search', 'all_items_enquired']);
        $purchaseRequisitions = $this->purchaseRequisitionService->getRequisitions($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase requisitions retrieved', PurchaseRequisitionResource::collection($purchaseRequisitions), $purchaseRequisitions);
    }
    

    public function counts(Request $request)
    {
        $filters = $request->only(['department_id', 'from_date', 'to_date', 'search']);
        $counts = $this->purchaseRequisitionService->getRequisitionCounts($filters);

        return $this->success('Purchase requisition counts retrieved', $counts);
    }

    public function show(PurchaseRequisition $purchaseRequisition)
    {
        $purchaseRequisition = $this->purchaseRequisitionService->getRequisitionById($purchaseRequisition->id);

        return $this->success('Purchase requisition retrieved', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'requisition_date' => ['required', 'date'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'priority' => ['nullable', 'string', 'in:' . implode(',', PurchaseRequisition::PRIORITIES)],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.item_description' => ['nullable', 'string'],
            'items.*.required_qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.required_date' => ['nullable', 'date'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        $purchaseRequisition = $this->purchaseRequisitionService->createRequisition($data);

        return $this->created('Purchase requisition created', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function update(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        $this->assertNotStale($purchaseRequisition, $request->input('updated_at'));

        $data = $request->validate([
            'requisition_date' => ['sometimes', 'required', 'date'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'priority' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', PurchaseRequisition::PRIORITIES)],
            'remarks' => ['sometimes', 'nullable', 'string'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.item_id' => ['required_with:items', 'integer', 'exists:item_master,id'],
            'items.*.item_description' => ['nullable', 'string'],
            'items.*.required_qty' => ['required_with:items', 'numeric', 'min:0.001'],
            'items.*.uom_id' => ['required_with:items', 'integer', 'exists:uoms,id'],
            'items.*.required_date' => ['nullable', 'date'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        $purchaseRequisition = $this->purchaseRequisitionService->updateRequisition($purchaseRequisition->id, $data);

        return $this->success('Purchase requisition updated', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function destroy(PurchaseRequisition $purchaseRequisition)
    {
        $this->purchaseRequisitionService->deleteRequisition($purchaseRequisition->id);

        return $this->success('Purchase requisition deleted');
    }

    public function approve(PurchaseRequisition $purchaseRequisition)
    {
        $purchaseRequisition = $this->purchaseRequisitionService->approve($purchaseRequisition->id);

        return $this->success('Purchase requisition approved', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function reject(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        $data = $request->validate([
            'remarks' => ['nullable', 'string'],
        ]);

        $purchaseRequisition = $this->purchaseRequisitionService->reject($purchaseRequisition->id, $data['remarks'] ?? null);

        return $this->success('Purchase requisition rejected', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function close(PurchaseRequisition $purchaseRequisition)
    {
        $purchaseRequisition = $this->purchaseRequisitionService->close($purchaseRequisition->id);

        return $this->success('Purchase requisition closed', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function cancel(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        $data = $request->validate([
            'remarks' => ['nullable', 'string'],
        ]);

        $purchaseRequisition = $this->purchaseRequisitionService->cancel($purchaseRequisition->id, $data['remarks'] ?? null);

        return $this->success('Purchase requisition cancelled', PurchaseRequisitionResource::make($purchaseRequisition));
    }

    public function pdf(PurchaseRequisition $purchaseRequisition)
    {
        $purchaseRequisition = $this->purchaseRequisitionService->getRequisitionById($purchaseRequisition->id);

        return Pdf::loadView('pdf.purchase-requisition', ['requisition' => $purchaseRequisition])
            ->download("{$purchaseRequisition->requisition_number}.pdf");
    }
}

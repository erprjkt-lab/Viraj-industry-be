<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class PurchaseOrderController extends ApiController
{
    public function __construct(private PurchaseOrderService $purchaseOrderService)
    {
        $this->middleware('permission:read purchase-orders')->only(['index', 'show', 'pdf']);
        $this->middleware('permission:write purchase-orders')->only(['store']);
        $this->middleware('permission:modify purchase-orders')->only(['update']);
        $this->middleware('permission:delete purchase-orders')->only(['destroy']);
        $this->middleware('permission:approve purchase-orders')->only(['approve']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'supplier_id', 'from_date', 'to_date']);
        $purchaseOrders = $this->purchaseOrderService->getOrders($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase orders retrieved', PurchaseOrderResource::collection($purchaseOrders), $purchaseOrders);
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder = $this->purchaseOrderService->getOrderById($purchaseOrder->id);

        return $this->success('Purchase order retrieved', PurchaseOrderResource::make($purchaseOrder));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        $purchaseOrder = $this->purchaseOrderService->createDirect($data);

        return $this->created('Purchase order created', PurchaseOrderResource::make($purchaseOrder));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->assertNotStale($purchaseOrder, $request->input('updated_at'));

        $data = $request->validate($this->rules(false));

        $purchaseOrder = $this->purchaseOrderService->updateOrder($purchaseOrder->id, $data);

        return $this->success('Purchase order updated', PurchaseOrderResource::make($purchaseOrder));
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        $this->purchaseOrderService->deleteOrder($purchaseOrder->id);

        return $this->success('Purchase order deleted');
    }

    public function approve(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder = $this->purchaseOrderService->approve($purchaseOrder->id);

        return $this->success('Purchase order approved', PurchaseOrderResource::make($purchaseOrder));
    }

    public function pdf(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder = $this->purchaseOrderService->getOrderById($purchaseOrder->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.purchase-order', ['order' => $purchaseOrder, 'fillerHeight' => $fillerHeight]))
            ->download("{$purchaseOrder->po_number}.pdf");
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'po_date' => [$presence, 'date'],
            'supplier_id' => [$presence, 'integer', 'exists:party_master,id'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'payment_terms' => ['nullable', 'string'],
            'delivery_terms' => ['nullable', 'string'],
            'freight_amount' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.ordered_qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.delivery_date' => ['nullable', 'date'],
            'items.*.remarks' => ['nullable', 'string'],
        ];
    }
}

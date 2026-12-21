<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesOrderResource;
use App\Models\SalesOrder;
use App\Models\SalesQuotation;
use App\Services\SalesOrderService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class SalesOrderController extends ApiController
{
    public function __construct(private SalesOrderService $salesOrderService)
    {
        $this->middleware('permission:read sales-orders')->only(['index', 'show', 'pdf']);
        $this->middleware('permission:write sales-orders')->only(['store', 'fromQuotation']);
        $this->middleware('permission:modify sales-orders')->only(['update', 'cancel']);
        $this->middleware('permission:delete sales-orders')->only(['destroy']);
        $this->middleware('permission:approve sales-orders')->only(['approve']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'party_id', 'from_date', 'to_date', 'search']);
        $salesOrders = $this->salesOrderService->getOrders($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales orders retrieved', SalesOrderResource::collection($salesOrders), $salesOrders);
    }

    public function show(SalesOrder $salesOrder)
    {
        $salesOrder = $this->salesOrderService->getOrderById($salesOrder->id);

        return $this->success('Sales order retrieved', SalesOrderResource::make($salesOrder));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->directRules(true));

        $salesOrder = $this->salesOrderService->createDirect($data);

        return $this->created('Sales order created', SalesOrderResource::make($salesOrder));
    }

    public function fromQuotation(Request $request, SalesQuotation $salesQuotation)
    {
        $data = $request->validate([
            'order_date' => ['nullable', 'date'],
            'customer_po_no' => ['nullable', 'string', 'max:50'],
            'customer_po_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.sales_quotation_item_id' => ['required', 'integer', 'exists:sales_quotation_items,id'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.committed_date' => ['nullable', 'date'],
        ]);

        $salesOrder = $this->salesOrderService->createFromQuotation($salesQuotation->id, $data);

        return $this->created('Sales order created from sales quotation', SalesOrderResource::make($salesOrder));
    }

    public function update(Request $request, SalesOrder $salesOrder)
    {
        $data = $request->validate($this->directRules(false));

        $salesOrder = $this->salesOrderService->updateOrder($salesOrder->id, $data);

        return $this->success('Sales order updated', SalesOrderResource::make($salesOrder));
    }

    public function destroy(SalesOrder $salesOrder)
    {
        $this->salesOrderService->deleteOrder($salesOrder->id);

        return $this->success('Sales order deleted');
    }

    public function approve(SalesOrder $salesOrder)
    {
        $salesOrder = $this->salesOrderService->approve($salesOrder->id);

        return $this->success('Sales order approved', SalesOrderResource::make($salesOrder));
    }

    public function cancel(Request $request, SalesOrder $salesOrder)
    {
        $data = $request->validate(['reason' => ['nullable', 'string']]);

        $salesOrder = $this->salesOrderService->cancel($salesOrder->id, $data['reason'] ?? null);

        return $this->success('Sales order cancelled', SalesOrderResource::make($salesOrder));
    }

    public function pdf(SalesOrder $salesOrder)
    {
        $salesOrder = $this->salesOrderService->getOrderById($salesOrder->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.sales-order', ['order' => $salesOrder, 'fillerHeight' => $fillerHeight]))
            ->download("{$salesOrder->order_number}.pdf");
    }

    protected function directRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'party_id' => [$presence, 'integer', 'exists:party_master,id'],
            'party_state_code' => ['nullable', 'string', 'max:2'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'gst_type' => ['nullable', 'string'],
            'order_date' => [$presence, 'date'],
            'customer_po_no' => ['nullable', 'string', 'max:50'],
            'customer_po_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.committed_date' => ['nullable', 'date'],
            'items.*.item_remark' => ['nullable', 'string'],
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\DeliveryChallanResource;
use App\Models\DeliveryChallan;
use App\Models\SalesOrder;
use App\Services\DeliveryChallanService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class DeliveryChallanController extends ApiController
{
    public function __construct(private DeliveryChallanService $deliveryChallanService)
    {
        $this->middleware('permission:read delivery-challans')->only(['index', 'show', 'byOrder', 'pdf']);
        $this->middleware('permission:write delivery-challans')->only(['store']);
        $this->middleware('permission:modify delivery-challans')->only(['cancel']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'party_id', 'sales_order_id', 'from_date', 'to_date']);
        $challans = $this->deliveryChallanService->getChallans($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Delivery challans retrieved', DeliveryChallanResource::collection($challans), $challans);
    }

    public function show(DeliveryChallan $deliveryChallan)
    {
        $deliveryChallan = $this->deliveryChallanService->getChallanById($deliveryChallan->id);

        return $this->success('Delivery challan retrieved', DeliveryChallanResource::make($deliveryChallan));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $deliveryChallan = $this->deliveryChallanService->create($data);

        return $this->created('Delivery challan created', DeliveryChallanResource::make($deliveryChallan));
    }

    public function byOrder(SalesOrder $salesOrder)
    {
        $challans = $this->deliveryChallanService->getChallansForOrder($salesOrder->id);

        return $this->success('Delivery challans retrieved', DeliveryChallanResource::collection($challans));
    }

    public function cancel(DeliveryChallan $deliveryChallan)
    {
        $deliveryChallan = $this->deliveryChallanService->cancel($deliveryChallan->id);

        return $this->success('Delivery challan cancelled', DeliveryChallanResource::make($deliveryChallan));
    }

    public function pdf(DeliveryChallan $deliveryChallan)
    {
        $deliveryChallan = $this->deliveryChallanService->getChallanById($deliveryChallan->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.delivery-challan', ['challan' => $deliveryChallan, 'fillerHeight' => $fillerHeight]))
            ->download("{$deliveryChallan->challan_number}.pdf");
    }

    // Each line either carries a sales_order_item_id (dispatch against that
    // order line — item_id/uom_id/rate default from it) or omits it for a
    // fully direct line, so item_id/uom_id/rate become required in that case.
    protected function rules(): array
    {
        return [
            'party_id' => ['required', 'integer', 'exists:party_master,id'],
            'party_state_code' => ['nullable', 'string', 'max:2'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'gst_type' => ['nullable', 'string'],
            'challan_date' => ['required', 'date'],
            'vehicle_no' => ['nullable', 'string', 'max:30'],
            'lr_no' => ['nullable', 'string', 'max:30'],
            'lr_date' => ['nullable', 'date'],
            'transporter_name' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sales_order_item_id' => ['nullable', 'integer', 'exists:sales_order_items,id'],
            'items.*.item_id' => ['required_without:items.*.sales_order_item_id', 'integer', 'exists:item_master,id'],
            'items.*.uom_id' => ['required_without:items.*.sales_order_item_id', 'integer', 'exists:uoms,id'],
            'items.*.rate' => ['required_without:items.*.sales_order_item_id', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.item_remark' => ['nullable', 'string'],
            'items.*.stocks' => ['required', 'array', 'min:1'],
            'items.*.stocks.*.location_id' => ['required', 'integer', 'exists:location_master,id'],
            'items.*.stocks.*.batch_no' => ['nullable', 'string', 'max:50'],
            'items.*.stocks.*.heat_no' => ['nullable', 'string', 'max:50'],
            'items.*.stocks.*.serial_no' => ['nullable', 'string', 'max:50'],
            'items.*.stocks.*.qty' => ['required', 'numeric', 'min:0.0001'],
        ];
    }
}

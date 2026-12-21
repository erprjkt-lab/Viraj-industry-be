<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesInvoiceResource;
use App\Models\SalesInvoice;
use App\Services\SalesInvoiceService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class SalesInvoiceController extends ApiController
{
    public function __construct(private SalesInvoiceService $salesInvoiceService)
    {
        $this->middleware('permission:read sales-invoices')->only(['index', 'show', 'pdf']);
        $this->middleware('permission:write sales-invoices')->only(['store', 'fromChallan']);
        $this->middleware('permission:modify sales-invoices')->only(['update', 'cancel']);
        $this->middleware('permission:delete sales-invoices')->only(['destroy']);
        $this->middleware('permission:approve sales-invoices')->only(['post']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'party_id', 'from_date', 'to_date', 'search']);
        $invoices = $this->salesInvoiceService->getInvoices($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales invoices retrieved', SalesInvoiceResource::collection($invoices), $invoices);
    }

    public function show(SalesInvoice $salesInvoice)
    {
        $salesInvoice = $this->salesInvoiceService->getInvoiceById($salesInvoice->id);

        return $this->success('Sales invoice retrieved', SalesInvoiceResource::make($salesInvoice));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->directRules(true));

        $salesInvoice = $this->salesInvoiceService->createDirect($data);

        return $this->created('Sales invoice created', SalesInvoiceResource::make($salesInvoice));
    }

    public function fromChallan(Request $request)
    {
        $data = $request->validate([
            'invoice_date' => ['nullable', 'date'],
            'vehicle_no' => ['nullable', 'string', 'max:20'],
            'transport_mode' => ['nullable', 'string', 'max:50'],
            'eway_bill_no' => ['nullable', 'string', 'max:30'],
            'round_off' => ['nullable', 'numeric'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.delivery_challan_item_id' => ['required', 'integer', 'exists:delivery_challan_items,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.item_remark' => ['nullable', 'string'],
        ]);

        $salesInvoice = $this->salesInvoiceService->createFromChallan($data);

        return $this->created('Sales invoice created from delivery challan', SalesInvoiceResource::make($salesInvoice));
    }

    public function update(Request $request, SalesInvoice $salesInvoice)
    {
        $data = $request->validate($this->directRules(false));

        $salesInvoice = $this->salesInvoiceService->updateInvoice($salesInvoice->id, $data);

        return $this->success('Sales invoice updated', SalesInvoiceResource::make($salesInvoice));
    }

    public function destroy(SalesInvoice $salesInvoice)
    {
        $this->salesInvoiceService->deleteInvoice($salesInvoice->id);

        return $this->success('Sales invoice deleted');
    }

    public function post(SalesInvoice $salesInvoice)
    {
        $salesInvoice = $this->salesInvoiceService->post($salesInvoice->id);

        return $this->success('Sales invoice posted', SalesInvoiceResource::make($salesInvoice));
    }

    public function cancel(SalesInvoice $salesInvoice)
    {
        $salesInvoice = $this->salesInvoiceService->cancel($salesInvoice->id);

        return $this->success('Sales invoice cancelled', SalesInvoiceResource::make($salesInvoice));
    }

    public function pdf(SalesInvoice $salesInvoice)
    {
        $salesInvoice = $this->salesInvoiceService->getInvoiceById($salesInvoice->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.sales-invoice', ['invoice' => $salesInvoice, 'fillerHeight' => $fillerHeight]))
            ->download("{$salesInvoice->invoice_number}.pdf");
    }

    protected function directRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'party_id' => [$presence, 'integer', 'exists:party_master,id'],
            'party_state_code' => ['nullable', 'string', 'max:2'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'gst_type' => ['nullable', 'string'],
            'vehicle_no' => ['nullable', 'string', 'max:20'],
            'transport_mode' => ['nullable', 'string', 'max:50'],
            'eway_bill_no' => ['nullable', 'string', 'max:30'],
            'round_off' => ['nullable', 'numeric'],
            'invoice_date' => [$presence, 'date'],
            'remarks' => ['nullable', 'string'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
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

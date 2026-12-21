<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseInvoiceResource;
use App\Models\PurchaseInvoice;
use App\Services\PurchaseInvoiceService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class PurchaseInvoiceController extends ApiController
{
    public function __construct(private PurchaseInvoiceService $purchaseInvoiceService)
    {
        $this->middleware('permission:read purchase-invoices')->only(['index', 'show', 'pdf']);
        $this->middleware('permission:write purchase-invoices')->only(['store', 'fromGrn']);
        $this->middleware('permission:modify purchase-invoices')->only(['update', 'cancel']);
        $this->middleware('permission:delete purchase-invoices')->only(['destroy']);
        $this->middleware('permission:approve purchase-invoices')->only(['post']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'supplier_id', 'from_date', 'to_date', 'search']);
        $invoices = $this->purchaseInvoiceService->getInvoices($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase invoices retrieved', PurchaseInvoiceResource::collection($invoices), $invoices);
    }

    public function show(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice = $this->purchaseInvoiceService->getInvoiceById($purchaseInvoice->id);

        return $this->success('Purchase invoice retrieved', PurchaseInvoiceResource::make($purchaseInvoice));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->directRules(true));

        $purchaseInvoice = $this->purchaseInvoiceService->createDirect($data);

        return $this->created('Purchase invoice created', PurchaseInvoiceResource::make($purchaseInvoice));
    }

    public function fromGrn(Request $request)
    {
        $data = $request->validate([
            'invoice_date' => ['nullable', 'date'],
            'supplier_invoice_no' => ['nullable', 'string'],
            'supplier_invoice_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.grn_item_id' => ['required', 'integer', 'exists:grn_items,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.uom_id' => ['nullable', 'integer', 'exists:uoms,id'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'items.*.item_remark' => ['nullable', 'string'],
        ]);

        $purchaseInvoice = $this->purchaseInvoiceService->createFromGrn($data);

        return $this->created('Purchase invoice created from GRN', PurchaseInvoiceResource::make($purchaseInvoice));
    }

    public function update(Request $request, PurchaseInvoice $purchaseInvoice)
    {
        $data = $request->validate($this->directRules(false));

        $purchaseInvoice = $this->purchaseInvoiceService->updateInvoice($purchaseInvoice->id, $data);

        return $this->success('Purchase invoice updated', PurchaseInvoiceResource::make($purchaseInvoice));
    }

    public function destroy(PurchaseInvoice $purchaseInvoice)
    {
        $this->purchaseInvoiceService->deleteInvoice($purchaseInvoice->id);

        return $this->success('Purchase invoice deleted');
    }

    public function post(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice = $this->purchaseInvoiceService->post($purchaseInvoice->id);

        return $this->success('Purchase invoice posted', PurchaseInvoiceResource::make($purchaseInvoice));
    }

    public function cancel(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice = $this->purchaseInvoiceService->cancel($purchaseInvoice->id);

        return $this->success('Purchase invoice cancelled', PurchaseInvoiceResource::make($purchaseInvoice));
    }

    public function pdf(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice = $this->purchaseInvoiceService->getInvoiceById($purchaseInvoice->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.purchase-invoice', ['invoice' => $purchaseInvoice, 'fillerHeight' => $fillerHeight]))
            ->download("{$purchaseInvoice->invoice_number}.pdf");
    }

    protected function directRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'supplier_id' => [$presence, 'integer', 'exists:party_master,id'],
            'supplier_invoice_no' => ['nullable', 'string'],
            'supplier_invoice_date' => ['nullable', 'date'],
            'invoice_date' => [$presence, 'date'],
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
            'items.*.item_remark' => ['nullable', 'string'],
        ];
    }
}

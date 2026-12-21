<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseEnquiryResource;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseEnquiry;
use App\Services\PurchaseEnquiryService;
use App\Services\PurchaseOrderService;
use App\Services\SupplierQuotationService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PurchaseEnquiryController extends ApiController
{
    public function __construct(
        private PurchaseEnquiryService $purchaseEnquiryService,
        private SupplierQuotationService $supplierQuotationService,
        private PurchaseOrderService $purchaseOrderService,
    ) {
        $this->middleware('permission:read purchase-enquiries')->only(['index', 'show', 'quotationComparison', 'pdf']);
        $this->middleware('permission:write purchase-enquiries')->only(['store', 'fromRequisitions', 'selectSupplier', 'createPurchaseOrder']);
        $this->middleware('permission:modify purchase-enquiries')->only(['update', 'cancel']);
        $this->middleware('permission:delete purchase-enquiries')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'priority', 'supplier_id', 'pr_number', 'from_date', 'to_date', 'search']);
        $purchaseEnquiries = $this->purchaseEnquiryService->getEnquiries($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase enquiries retrieved', PurchaseEnquiryResource::collection($purchaseEnquiries), $purchaseEnquiries);
    }

    public function show(PurchaseEnquiry $purchaseEnquiry)
    {
        $purchaseEnquiry = $this->purchaseEnquiryService->getEnquiryById($purchaseEnquiry->id);

        return $this->success('Purchase enquiry retrieved', PurchaseEnquiryResource::make($purchaseEnquiry));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->itemSupplierRules(true) + [
            'enquiry_date' => ['required', 'date'],
            'enquiry_due_date' => ['nullable', 'date', 'after_or_equal:enquiry_date'],
            'priority' => ['nullable', 'string', 'in:' . implode(',', PurchaseEnquiry::PRIORITIES)],
            'remarks' => ['nullable', 'string'],
        ]);

        $purchaseEnquiry = $this->purchaseEnquiryService->createManual($data);

        return $this->created('Purchase enquiry created', PurchaseEnquiryResource::make($purchaseEnquiry));
    }

    public function fromRequisitions(Request $request)
    {
        $data = $request->validate([
            'purchase_requisition_ids' => ['required', 'array', 'min:1'],
            'purchase_requisition_ids.*' => ['integer', 'exists:purchase_requisitions,id'],
            'supplier_ids' => ['required', 'array', 'min:1'],
            'supplier_ids.*' => ['integer', 'exists:party_master,id'],
            'enquiry_date' => ['nullable', 'date'],
            'enquiry_due_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'in:' . implode(',', PurchaseEnquiry::PRIORITIES)],
            'remarks' => ['nullable', 'string'],
        ]);

        $purchaseEnquiry = $this->purchaseEnquiryService->createFromRequisitions($data);

        return $this->created('Purchase enquiry created from purchase requisitions', PurchaseEnquiryResource::make($purchaseEnquiry));
    }

    public function update(Request $request, PurchaseEnquiry $purchaseEnquiry)
    {
        $data = $request->validate($this->itemSupplierRules(false) + [
            'enquiry_date' => ['sometimes', 'required', 'date'],
            'enquiry_due_date' => ['sometimes', 'nullable', 'date'],
            'priority' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', PurchaseEnquiry::PRIORITIES)],
            'remarks' => ['sometimes', 'nullable', 'string'],
        ]);

        $purchaseEnquiry = $this->purchaseEnquiryService->updateEnquiry($purchaseEnquiry->id, $data);

        return $this->success('Purchase enquiry updated', PurchaseEnquiryResource::make($purchaseEnquiry));
    }

    public function destroy(PurchaseEnquiry $purchaseEnquiry)
    {
        $this->purchaseEnquiryService->deleteEnquiry($purchaseEnquiry->id);

        return $this->success('Purchase enquiry deleted');
    }

    public function cancel(Request $request, PurchaseEnquiry $purchaseEnquiry)
    {
        $data = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        $purchaseEnquiry = $this->purchaseEnquiryService->cancel($purchaseEnquiry->id, $data['reason']);

        return $this->success('Purchase enquiry cancelled', PurchaseEnquiryResource::make($purchaseEnquiry));
    }

    public function quotationComparison(PurchaseEnquiry $purchaseEnquiry)
    {
        $comparison = $this->supplierQuotationService->compare($purchaseEnquiry->id);

        return $this->success('Quotation comparison retrieved', $comparison);
    }

    public function selectSupplier(Request $request, PurchaseEnquiry $purchaseEnquiry)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'quotation_id' => ['required', 'integer'],
            'remarks' => ['nullable', 'string'],
        ]);

        $purchaseEnquiry = $this->supplierQuotationService->selectSupplier(
            $purchaseEnquiry->id,
            $data['supplier_id'],
            $data['quotation_id'],
            $data['remarks'] ?? null,
        );

        return $this->success('Supplier selected', PurchaseEnquiryResource::make($purchaseEnquiry));
    }

    public function createPurchaseOrder(Request $request, PurchaseEnquiry $purchaseEnquiry)
    {
        $data = $request->validate([
            'force' => ['sometimes', 'boolean'],
        ]);

        $purchaseOrder = $this->purchaseOrderService->createFromEnquiry($purchaseEnquiry->id, (bool) ($data['force'] ?? false));

        return $this->created('Purchase order created', PurchaseOrderResource::make($purchaseOrder));
    }

    public function pdf(Request $request, PurchaseEnquiry $purchaseEnquiry)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:party_master,id'],
        ]);

        $purchaseEnquiry = $this->purchaseEnquiryService->getEnquiryById($purchaseEnquiry->id);

        $enquirySupplier = $purchaseEnquiry->suppliers->firstWhere('supplier_id', (int) $data['supplier_id']);

        if (! $enquirySupplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'This supplier was not included on this purchase enquiry.',
            ]);
        }

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.purchase-enquiry', [
                'enquiry' => $purchaseEnquiry,
                'enquirySupplier' => $enquirySupplier,
                'fillerHeight' => $fillerHeight,
            ]))->download("{$purchaseEnquiry->enquiry_number}-{$enquirySupplier->supplier->party_code}.pdf");
    }

    protected function itemSupplierRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'supplier_ids' => [$presence, 'array', 'min:1'],
            'supplier_ids.*' => ['integer', 'exists:party_master,id'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.purchase_requisition_item_id' => ['nullable', 'integer', 'exists:purchase_requisition_items,id'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.item_description' => ['nullable', 'string'],
            'items.*.required_qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.required_date' => ['nullable', 'date'],
            'items.*.preferred_delivery_date' => ['nullable', 'date'],
            'items.*.remarks' => ['nullable', 'string'],
        ];
    }
}

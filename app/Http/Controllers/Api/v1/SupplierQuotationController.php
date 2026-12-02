<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SupplierQuotationResource;
use App\Models\PurchaseEnquiry;
use App\Models\SupplierQuotation;
use App\Services\SupplierQuotationService;
use Illuminate\Http\Request;

class SupplierQuotationController extends ApiController
{
    public function __construct(private SupplierQuotationService $supplierQuotationService)
    {
        $this->middleware('permission:read purchase-enquiries')->only(['index', 'show']);
        $this->middleware('permission:write purchase-enquiries')->only(['store']);
        $this->middleware('permission:modify purchase-enquiries')->only(['update']);
    }

    public function index(PurchaseEnquiry $purchaseEnquiry)
    {
        $quotations = $this->supplierQuotationService->getByEnquiry($purchaseEnquiry->id);

        return $this->success('Supplier quotations retrieved', SupplierQuotationResource::collection($quotations));
    }

    public function show(SupplierQuotation $quotation)
    {
        $quotation = $this->supplierQuotationService->getById($quotation->id);

        return $this->success('Supplier quotation retrieved', SupplierQuotationResource::make($quotation));
    }

    public function store(Request $request, PurchaseEnquiry $purchaseEnquiry)
    {
        $data = $request->validate($this->rules(true));

        $quotation = $this->supplierQuotationService->record($purchaseEnquiry->id, $data);

        return $this->created('Supplier quotation recorded', SupplierQuotationResource::make($quotation));
    }

    public function update(Request $request, SupplierQuotation $quotation)
    {
        $data = $request->validate($this->rules(false));

        $quotation = $this->supplierQuotationService->update($quotation->id, $data);

        return $this->success('Supplier quotation updated', SupplierQuotationResource::make($quotation));
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'purchase_enquiry_supplier_id' => [$presence, 'integer', 'exists:purchase_enquiry_suppliers,id'],
            'quotation_number' => ['nullable', 'string', 'max:30'],
            'quotation_date' => [$presence, 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:quotation_date'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'payment_terms' => ['nullable', 'string'],
            'delivery_terms' => ['nullable', 'string'],
            'freight_amount' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.purchase_enquiry_item_id' => ['required', 'integer', 'exists:purchase_enquiry_items,id'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.quoted_qty' => ['required', 'numeric', 'min:0.0001'],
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

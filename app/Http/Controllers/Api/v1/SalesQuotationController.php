<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesQuotationResource;
use App\Models\SalesEnquiry;
use App\Models\SalesQuotation;
use App\Services\SalesQuotationService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class SalesQuotationController extends ApiController
{
    public function __construct(private SalesQuotationService $salesQuotationService)
    {
        $this->middleware('permission:read sales-quotations')->only(['index', 'show', 'pdf']);
        $this->middleware('permission:write sales-quotations')->only(['store', 'fromEnquiry']);
        $this->middleware('permission:modify sales-quotations')->only(['update', 'revise']);
        $this->middleware('permission:delete sales-quotations')->only(['destroy']);
        $this->middleware('permission:approve sales-quotations')->only(['accept', 'reject']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'party_id', 'sales_enquiry_id', 'from_date', 'to_date', 'search']);
        $salesQuotations = $this->salesQuotationService->getQuotations($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales quotations retrieved', SalesQuotationResource::collection($salesQuotations), $salesQuotations);
    }

    public function show(SalesQuotation $salesQuotation)
    {
        $salesQuotation = $this->salesQuotationService->getById($salesQuotation->id);

        return $this->success('Sales quotation retrieved', SalesQuotationResource::make($salesQuotation));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true) + [
            'sales_enquiry_id' => ['nullable', 'integer', 'exists:sales_enquiries,id'],
            'party_id' => ['required_without:sales_enquiry_id', 'nullable', 'integer', 'exists:party_master,id'],
        ]);

        $salesQuotation = $this->salesQuotationService->create($data);

        return $this->created('Sales quotation created', SalesQuotationResource::make($salesQuotation));
    }

    public function fromEnquiry(Request $request, SalesEnquiry $salesEnquiry)
    {
        $data = $request->validate($this->rules(true));
        $data['sales_enquiry_id'] = $salesEnquiry->id;

        $salesQuotation = $this->salesQuotationService->create($data);

        return $this->created('Sales quotation created from sales enquiry', SalesQuotationResource::make($salesQuotation));
    }

    public function update(Request $request, SalesQuotation $salesQuotation)
    {
        $data = $request->validate($this->rules(false));

        $salesQuotation = $this->salesQuotationService->update($salesQuotation->id, $data);

        return $this->success('Sales quotation updated', SalesQuotationResource::make($salesQuotation));
    }

    public function destroy(SalesQuotation $salesQuotation)
    {
        $this->salesQuotationService->delete($salesQuotation->id);

        return $this->success('Sales quotation deleted');
    }

    public function accept(SalesQuotation $salesQuotation)
    {
        $salesQuotation = $this->salesQuotationService->accept($salesQuotation->id);

        return $this->success('Sales quotation accepted', SalesQuotationResource::make($salesQuotation));
    }

    public function reject(Request $request, SalesQuotation $salesQuotation)
    {
        $data = $request->validate(['reason' => ['nullable', 'string']]);

        $salesQuotation = $this->salesQuotationService->reject($salesQuotation->id, $data['reason'] ?? null);

        return $this->success('Sales quotation rejected', SalesQuotationResource::make($salesQuotation));
    }

    public function revise(SalesQuotation $salesQuotation)
    {
        $salesQuotation = $this->salesQuotationService->revise($salesQuotation->id);

        return $this->created('Sales quotation revised', SalesQuotationResource::make($salesQuotation));
    }

    public function pdf(SalesQuotation $salesQuotation)
    {
        $salesQuotation = $this->salesQuotationService->getById($salesQuotation->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.sales-quotation', ['quotation' => $salesQuotation, 'fillerHeight' => $fillerHeight]))
            ->download("{$salesQuotation->quotation_number}.pdf");
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'party_state_code' => ['nullable', 'string', 'max:2'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'gst_type' => ['nullable', 'string'],
            'quotation_date' => [$presence, 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:quotation_date'],
            'remarks' => ['nullable', 'string'],
            'items' => [$presence, 'array', 'min:1'],
            'items.*.sales_enquiry_item_id' => ['nullable', 'integer', 'exists:sales_enquiry_items,id'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.tool_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.gauge_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.sample_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.delivery_time' => ['nullable', 'string', 'max:50'],
            'items.*.drawing_rev_no' => ['nullable', 'string', 'max:20'],
            'items.*.item_remark' => ['nullable', 'string'],
        ];
    }
}

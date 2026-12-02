<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesEnquiryResource;
use App\Models\SalesEnquiry;
use App\Models\SalesEnquiryItem;
use App\Services\SalesEnquiryService;
use Illuminate\Http\Request;

class SalesEnquiryController extends ApiController
{
    public function __construct(private SalesEnquiryService $salesEnquiryService)
    {
        $this->middleware('permission:read sales-enquiries')->only(['index', 'show']);
        $this->middleware('permission:write sales-enquiries')->only(['store']);
        $this->middleware('permission:modify sales-enquiries')->only(['update', 'close']);
        $this->middleware('permission:delete sales-enquiries')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'party_id', 'from_date', 'to_date']);
        $salesEnquiries = $this->salesEnquiryService->getEnquiries($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales enquiries retrieved', SalesEnquiryResource::collection($salesEnquiries), $salesEnquiries);
    }

    public function show(SalesEnquiry $salesEnquiry)
    {
        $salesEnquiry = $this->salesEnquiryService->getEnquiryById($salesEnquiry->id);

        return $this->success('Sales enquiry retrieved', SalesEnquiryResource::make($salesEnquiry));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->itemRules(true) + [
            'enquiry_date' => ['required', 'date'],
            'party_id' => ['required', 'integer', 'exists:party_master,id'],
            'ref_by' => ['nullable', 'string'],
            'ref_no' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
        ]);

        $salesEnquiry = $this->salesEnquiryService->create($data);

        return $this->created('Sales enquiry created', SalesEnquiryResource::make($salesEnquiry));
    }

    public function update(Request $request, SalesEnquiry $salesEnquiry)
    {
        $data = $request->validate($this->itemRules(false) + [
            'enquiry_date' => ['sometimes', 'required', 'date'],
            'party_id' => ['sometimes', 'required', 'integer', 'exists:party_master,id'],
            'ref_by' => ['sometimes', 'nullable', 'string'],
            'ref_no' => ['sometimes', 'nullable', 'string'],
            'remarks' => ['sometimes', 'nullable', 'string'],
        ]);

        $salesEnquiry = $this->salesEnquiryService->updateEnquiry($salesEnquiry->id, $data);

        return $this->success('Sales enquiry updated', SalesEnquiryResource::make($salesEnquiry));
    }

    public function destroy(SalesEnquiry $salesEnquiry)
    {
        $this->salesEnquiryService->deleteEnquiry($salesEnquiry->id);

        return $this->success('Sales enquiry deleted');
    }

    public function close(SalesEnquiry $salesEnquiry)
    {
        $salesEnquiry = $this->salesEnquiryService->close($salesEnquiry->id);

        return $this->success('Sales enquiry closed', SalesEnquiryResource::make($salesEnquiry));
    }

    protected function itemRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'items' => [$presence, 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.annual_volume' => ['nullable', 'numeric', 'min:0'],
            'items.*.drawing_no' => ['nullable', 'string', 'max:50'],
            'items.*.process_route' => ['nullable', 'string', 'max:150'],
            'items.*.fg_weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.gross_weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.drawing_received' => ['nullable', 'boolean'],
            'items.*.feasible_status' => ['nullable', 'string', 'in:' . implode(',', SalesEnquiryItem::FEASIBLE_STATUSES)],
            'items.*.item_remark' => ['nullable', 'string'],
        ];
    }
}

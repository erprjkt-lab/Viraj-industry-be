<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CustomerComplaintResource;
use App\Models\CustomerComplaint;
use App\Services\CustomerComplaintService;
use Illuminate\Http\Request;

class CustomerComplaintController extends ApiController
{
    public function __construct(private CustomerComplaintService $customerComplaintService)
    {
        $this->middleware('permission:read customer-complaints')->only(['index', 'show']);
        $this->middleware('permission:write customer-complaints')->only(['store']);
        $this->middleware('permission:modify customer-complaints')->only(['update', 'startReview', 'close']);
        $this->middleware('permission:delete customer-complaints')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'party_id', 'search']);
        $complaints = $this->customerComplaintService->getComplaints($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Customer complaints retrieved', CustomerComplaintResource::collection($complaints), $complaints);
    }

    public function show(CustomerComplaint $customerComplaint)
    {
        $complaint = $this->customerComplaintService->getComplaintById($customerComplaint->id);

        return $this->success('Customer complaint retrieved', CustomerComplaintResource::make($complaint));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'complaint_date' => ['required', 'date'],
            'party_id' => ['required', 'integer', 'exists:party_master,id'],
            'sales_invoice_id' => ['nullable', 'integer', 'exists:sales_invoices,id'],
            'item_id' => ['required', 'integer', 'exists:item_master,id'],
            'complaint_description' => ['required', 'string'],
            'product_returned' => ['nullable', 'boolean'],
            'return_location_id' => ['nullable', 'integer', 'exists:location_master,id'],
            'batch_no' => ['nullable', 'string', 'max:100'],
            'returned_qty' => ['nullable', 'numeric', 'gt:0'],
            'defect_image' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $complaint = $this->customerComplaintService->createComplaint($data, $request->file('defect_image'));

        return $this->created('Customer complaint recorded', CustomerComplaintResource::make($complaint));
    }

    public function update(Request $request, CustomerComplaint $customerComplaint)
    {
        $data = $request->validate([
            'complaint_date' => ['sometimes', 'date'],
            'sales_invoice_id' => ['nullable', 'integer', 'exists:sales_invoices,id'],
            'complaint_description' => ['sometimes', 'string'],
        ]);

        $complaint = $this->customerComplaintService->updateComplaint($customerComplaint->id, $data);

        return $this->success('Customer complaint updated', CustomerComplaintResource::make($complaint));
    }

    public function destroy(CustomerComplaint $customerComplaint)
    {
        $this->customerComplaintService->deleteComplaint($customerComplaint->id);

        return $this->success('Customer complaint deleted');
    }

    public function startReview(CustomerComplaint $customerComplaint)
    {
        $complaint = $this->customerComplaintService->startReview($customerComplaint->id);

        return $this->success('Customer complaint moved into review', CustomerComplaintResource::make($complaint));
    }

    public function close(CustomerComplaint $customerComplaint)
    {
        $complaint = $this->customerComplaintService->close($customerComplaint->id);

        return $this->success('Customer complaint closed', CustomerComplaintResource::make($complaint));
    }
}

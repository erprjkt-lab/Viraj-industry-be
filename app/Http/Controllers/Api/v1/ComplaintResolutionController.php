<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ComplaintResolutionResource;
use App\Models\CustomerComplaint;
use App\Services\ComplaintResolutionService;
use Illuminate\Http\Request;

class ComplaintResolutionController extends ApiController
{
    public function __construct(private ComplaintResolutionService $complaintResolutionService)
    {
        $this->middleware('permission:read customer-complaints')->only(['index']);
        $this->middleware('permission:write customer-complaints')->only(['store']);
    }

    public function index(CustomerComplaint $customerComplaint)
    {
        $resolutions = $this->complaintResolutionService->getResolutionsForComplaint($customerComplaint->id);

        return $this->success('Complaint resolutions retrieved', ComplaintResolutionResource::collection($resolutions));
    }

    public function store(Request $request, CustomerComplaint $customerComplaint)
    {
        $data = $request->validate([
            'report_number' => ['required', 'string', 'max:30'],
            'action_taken' => ['required', 'string'],
            'customer_feedback_reference' => ['nullable', 'string', 'max:150'],
            'remark' => ['nullable', 'string'],
            'report_document' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        $resolution = $this->complaintResolutionService->createResolution(
            $customerComplaint->id,
            $data,
            $request->file('report_document')
        );

        return $this->created('Complaint resolution recorded', ComplaintResolutionResource::make($resolution));
    }
}

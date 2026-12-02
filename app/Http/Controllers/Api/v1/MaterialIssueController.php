<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MaterialIssueResource;
use App\Models\JobCard;
use App\Models\MaterialIssue;
use App\Services\MaterialIssueService;
use Illuminate\Http\Request;

class MaterialIssueController extends ApiController
{
    public function __construct(private MaterialIssueService $materialIssueService)
    {
        $this->middleware('permission:read job-cards')->only(['index']);
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $issues = $this->materialIssueService->getMaterialIssues($jobCard->id);

        return $this->success('Material issues retrieved', MaterialIssueResource::collection($issues));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'component_item_id' => ['required', 'integer', 'exists:item_master,id'],
            'process_id' => ['nullable', 'integer', 'exists:processes,id'],
            'issue_date' => ['nullable', 'date'],
            'batches' => ['required', 'array', 'min:1'],
            'batches.*.store_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'batches.*.batch_no' => ['nullable', 'string', 'max:50'],
            'batches.*.heat_no' => ['nullable', 'string', 'max:50'],
            'batches.*.serial_no' => ['nullable', 'string', 'max:50'],
            'batches.*.issued_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $issues = $this->materialIssueService->issue($jobCard->id, $data);

        return $this->created('Material issued', MaterialIssueResource::collection($issues));
    }

    public function destroy(MaterialIssue $materialIssue)
    {
        $this->materialIssueService->deleteIssue($materialIssue->id);

        return $this->success('Material issue deleted');
    }
}

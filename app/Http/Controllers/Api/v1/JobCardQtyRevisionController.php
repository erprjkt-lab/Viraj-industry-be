<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardQtyRevisionResource;
use App\Models\JobCard;
use App\Models\JobCardQtyRevision;
use App\Services\JobCardQtyRevisionService;
use Illuminate\Http\Request;

class JobCardQtyRevisionController extends ApiController
{
    public function __construct(private JobCardQtyRevisionService $jobCardQtyRevisionService)
    {
        $this->middleware('permission:read job-cards')->only(['index']);
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $revisions = $this->jobCardQtyRevisionService->getRevisionsForJobCard($jobCard->id);

        return $this->success('Job card quantity revisions retrieved', JobCardQtyRevisionResource::collection($revisions));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'new_qty' => ['required', 'numeric', 'gt:0'],
            // Optional: sent to add, change or (null) remove the sales order link.
            'sales_order_line_id' => ['sometimes', 'nullable', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $revision = $this->jobCardQtyRevisionService->revise($jobCard->id, $data);

        return $this->created('Job card quantity revised', array_merge(
            JobCardQtyRevisionResource::make($revision)->resolve($request),
            ['warning' => $this->jobCardQtyRevisionService->overAllocationWarning($jobCard->id)],
        ));
    }

    public function destroy(JobCardQtyRevision $qtyRevision)
    {
        $this->jobCardQtyRevisionService->deleteRevision($qtyRevision->id);

        return $this->success('Job card quantity revision undone');
    }
}

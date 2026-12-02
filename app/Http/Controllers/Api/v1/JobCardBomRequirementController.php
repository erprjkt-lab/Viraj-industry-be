<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardBomRequirementResource;
use App\Models\JobCard;
use App\Services\MaterialIssueService;

class JobCardBomRequirementController extends ApiController
{
    public function __construct(private MaterialIssueService $materialIssueService)
    {
        $this->middleware('permission:read job-cards')->only(['index', 'materialSummary']);
    }

    public function index(JobCard $jobCard)
    {
        $requirements = $this->materialIssueService->getBomRequirements($jobCard->id);

        return $this->success('Job card BOM requirements retrieved', JobCardBomRequirementResource::collection($requirements));
    }

    public function materialSummary(JobCard $jobCard)
    {
        $summary = $this->materialIssueService->getMaterialSummary($jobCard->id);

        return $this->success('Job card material summary retrieved', $summary);
    }
}

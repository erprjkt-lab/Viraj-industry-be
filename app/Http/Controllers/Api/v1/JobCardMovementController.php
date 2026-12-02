<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardMovementResource;
use App\Models\JobCard;
use App\Models\JobCardMovement;
use App\Services\JobCardMovementService;
use Illuminate\Http\Request;

class JobCardMovementController extends ApiController
{
    public function __construct(private JobCardMovementService $jobCardMovementService)
    {
        $this->middleware('permission:read job-cards')->only(['index', 'processSummary']);
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $movements = $this->jobCardMovementService->getMovementsForJobCard($jobCard->id);

        return $this->success('Job card movements retrieved', JobCardMovementResource::collection($movements));
    }

    public function processSummary(JobCard $jobCard)
    {
        $summary = $this->jobCardMovementService->getProcessSummary($jobCard->id);

        return $this->success('Process summary retrieved', $summary);
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'from_process_id' => ['required', 'integer', 'exists:processes,id'],
            'to_process_id' => ['nullable', 'integer', 'exists:processes,id'],
            'moved_qty' => ['required', 'numeric', 'gt:0'],
            'moved_at' => ['nullable', 'date'],
            'is_rework' => ['nullable', 'boolean'],
        ]);

        $movement = $this->jobCardMovementService->createMovement($jobCard->id, $data);

        return $this->created('Job card movement recorded', JobCardMovementResource::make($movement));
    }

    public function destroy(JobCardMovement $movement)
    {
        $this->jobCardMovementService->deleteMovement($movement->id);

        return $this->success('Job card movement deleted');
    }
}

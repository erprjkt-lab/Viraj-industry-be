<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CuttingJobResource;
use App\Models\CuttingJob;
use App\Models\JobCard;
use App\Services\CuttingJobService;
use Illuminate\Http\Request;

class CuttingJobController extends ApiController
{
    public function __construct(private CuttingJobService $cuttingJobService)
    {
        $this->middleware('permission:read cutting')->only(['index']);
        $this->middleware('permission:write cutting')->only(['store']);
        $this->middleware('permission:modify cutting')->only(['complete', 'uncomplete']);
        $this->middleware('permission:delete cutting')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $jobs = $this->cuttingJobService->getForJobCard($jobCard->id);

        return $this->success('Cutting jobs retrieved', CuttingJobResource::collection($jobs));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'raw_item_id' => ['required', 'integer', 'exists:item_master,id'],
            'store_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'batch_no' => ['nullable', 'string', 'max:50'],
            'heat_no' => ['nullable', 'string', 'max:50'],
            'issued_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $job = $this->cuttingJobService->create($jobCard->id, $data);

        return $this->created('Cutting job created', CuttingJobResource::make($job));
    }

    public function complete(Request $request, CuttingJob $cuttingJob)
    {
        $data = $request->validate([
            'end_piece_qty' => ['nullable', 'numeric', 'min:0'],
            'returned_qty' => ['nullable', 'numeric', 'min:0'],
            'batch_no' => ['nullable', 'string', 'max:50'],
            'heat_no' => ['nullable', 'string', 'max:50'],
        ]);

        $job = $this->cuttingJobService->complete($cuttingJob->id, $data);

        return $this->success('Cutting job completed', CuttingJobResource::make($job));
    }

    public function destroy(CuttingJob $cuttingJob)
    {
        $this->cuttingJobService->deleteJob($cuttingJob->id);

        return $this->success('Cutting job deleted');
    }

    public function uncomplete(CuttingJob $cuttingJob)
    {
        $job = $this->cuttingJobService->uncomplete($cuttingJob->id);

        return $this->success('Cutting job reverted', CuttingJobResource::make($job));
    }
}

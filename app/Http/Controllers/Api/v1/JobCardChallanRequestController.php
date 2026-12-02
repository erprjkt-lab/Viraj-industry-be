<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardChallanRequestResource;
use App\Models\JobCard;
use App\Models\JobCardChallanRequest;
use App\Services\JobCardChallanRequestService;
use Illuminate\Http\Request;

class JobCardChallanRequestController extends ApiController
{
    public function __construct(private JobCardChallanRequestService $jobCardChallanRequestService)
    {
        $this->middleware('permission:read job-card-challans')->only(['index', 'pending']);
        $this->middleware('permission:write job-card-challans')->only(['store']);
        $this->middleware('permission:delete job-card-challans')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $requests = $this->jobCardChallanRequestService->getRequestsForJobCard($jobCard->id);

        return $this->success('Challan requests retrieved', JobCardChallanRequestResource::collection($requests));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'process_id' => ['required', 'integer', 'exists:processes,id'],
            'requested_qty' => ['required', 'numeric', 'gt:0'],
            'is_rework' => ['nullable', 'boolean'],
        ]);

        $challanRequest = $this->jobCardChallanRequestService->create($jobCard->id, $data);

        return $this->created('Challan request created', JobCardChallanRequestResource::make($challanRequest));
    }

    public function pending(Request $request)
    {
        $filters = $request->only(['search']);
        $requests = $this->jobCardChallanRequestService->getPendingRequests($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Pending challan requests retrieved', JobCardChallanRequestResource::collection($requests), $requests);
    }

    public function destroy(JobCardChallanRequest $challanRequest)
    {
        $this->jobCardChallanRequestService->deleteRequest($challanRequest->id);

        return $this->success('Challan request deleted');
    }
}

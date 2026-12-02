<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MachinePlanResource;
use App\Models\JobCard;
use App\Models\MachinePlan;
use App\Services\MachinePlanService;
use Illuminate\Http\Request;

class MachinePlanController extends ApiController
{
    public function __construct(private MachinePlanService $machinePlanService)
    {
        $this->middleware('permission:read machine-plans')->only(['index']);
        $this->middleware('permission:write machine-plans')->only(['store']);
        $this->middleware('permission:modify machine-plans')->only(['updateStatus']);
    }

    public function index(JobCard $jobCard)
    {
        $plans = $this->machinePlanService->getForJobCard($jobCard->id);

        return $this->success('Machine plans retrieved', MachinePlanResource::collection($plans));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'machine_id' => ['required', 'integer', 'exists:item_master,id'],
            'process_id' => ['required', 'integer', 'exists:processes,id'],
            'sequence_no' => ['required', 'integer', 'min:1'],
        ]);

        $plan = $this->machinePlanService->create($jobCard->id, $data);

        return $this->created('Machine plan created', MachinePlanResource::make($plan));
    }

    public function updateStatus(Request $request, MachinePlan $machinePlan)
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:1,2'],
        ]);

        $plan = $this->machinePlanService->updateStatus($machinePlan->id, $data['status']);

        return $this->success('Machine plan status updated', MachinePlanResource::make($plan));
    }
}

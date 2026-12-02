<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardAcceptanceResource;
use App\Models\JobCardAcceptance;
use App\Models\JobCardMovement;
use App\Services\JobCardAcceptanceService;
use Illuminate\Http\Request;

class JobCardAcceptanceController extends ApiController
{
    public function __construct(private JobCardAcceptanceService $jobCardAcceptanceService)
    {
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function store(Request $request, JobCardMovement $movement)
    {
        $data = $request->validate([
            'accepted_qty' => ['required', 'numeric', 'min:0'],
            'short_qty' => ['nullable', 'numeric', 'min:0'],
            'accepted_at' => ['nullable', 'date'],
        ]);

        $acceptance = $this->jobCardAcceptanceService->accept($movement->id, $data);

        return $this->created('Job card movement accepted', JobCardAcceptanceResource::make($acceptance));
    }

    public function destroy(JobCardAcceptance $acceptance)
    {
        $this->jobCardAcceptanceService->deleteAcceptance($acceptance->id);

        return $this->success('Job card acceptance deleted');
    }
}

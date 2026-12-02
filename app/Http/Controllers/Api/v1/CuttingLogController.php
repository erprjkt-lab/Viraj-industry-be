<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CuttingLogResource;
use App\Models\CuttingJob;
use App\Models\CuttingLog;
use App\Services\CuttingLogService;
use Illuminate\Http\Request;

class CuttingLogController extends ApiController
{
    public function __construct(private CuttingLogService $cuttingLogService)
    {
        $this->middleware('permission:read cutting')->only(['index']);
        $this->middleware('permission:write cutting')->only(['store']);
        $this->middleware('permission:delete cutting')->only(['destroy']);
    }

    public function index(CuttingJob $cuttingJob)
    {
        $logs = $this->cuttingLogService->getForCuttingJob($cuttingJob->id);

        return $this->success('Cutting logs retrieved', CuttingLogResource::collection($logs));
    }

    public function store(Request $request, CuttingJob $cuttingJob)
    {
        $data = $request->validate([
            'log_date' => ['nullable', 'date'],
            'qty_cut' => ['required', 'numeric', 'gt:0'],
            'operator_id' => ['required', 'integer', 'exists:employees,id'],
        ]);

        $log = $this->cuttingLogService->addLog($cuttingJob->id, $data);

        return $this->created('Cutting log recorded', CuttingLogResource::make($log));
    }

    public function destroy(CuttingLog $log)
    {
        $this->cuttingLogService->deleteLog($log->id);

        return $this->success('Cutting log deleted');
    }
}

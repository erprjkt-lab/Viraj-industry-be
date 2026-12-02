<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MaintenanceLogResource;
use App\Models\MaintenanceLog;
use App\Services\MaintenanceLogService;
use Illuminate\Http\Request;

class MaintenanceLogController extends ApiController
{
    public function __construct(private MaintenanceLogService $maintenanceLogService)
    {
        $this->middleware('permission:read maintenance-logs')->only(['index', 'show']);
        $this->middleware('permission:write maintenance-logs')->only(['store', 'start', 'complete']);
        $this->middleware('permission:modify maintenance-logs')->only(['update']);
        $this->middleware('permission:delete maintenance-logs')->only(['destroy']);
        $this->middleware('permission:approve maintenance-logs')->only(['approve']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['machine_id', 'type', 'status', 'from_date', 'to_date']);
        $logs = $this->maintenanceLogService->getLogs($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Maintenance logs retrieved', MaintenanceLogResource::collection($logs), $logs);
    }

    public function show(MaintenanceLog $maintenanceLog)
    {
        $log = $this->maintenanceLogService->getLogById($maintenanceLog->id);

        return $this->success('Maintenance log retrieved', MaintenanceLogResource::make($log));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'machine_id' => ['required', 'integer', 'exists:item_master,id'],
            'reported_at' => ['nullable', 'date'],
            'performed_by' => ['nullable', 'integer', 'exists:employees,id'],
            'description' => ['required', 'string'],
        ]);

        $log = $this->maintenanceLogService->createLog($data);

        return $this->created('Breakdown reported', MaintenanceLogResource::make($log));
    }

    public function update(Request $request, MaintenanceLog $maintenanceLog)
    {
        $data = $request->validate([
            'description' => ['sometimes', 'string'],
            'performed_by' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
            'cost' => ['sometimes', 'nullable', 'numeric'],
        ]);

        $log = $this->maintenanceLogService->updateLog($maintenanceLog->id, $data);

        return $this->success('Maintenance log updated', MaintenanceLogResource::make($log));
    }

    public function destroy(MaintenanceLog $maintenanceLog)
    {
        $this->maintenanceLogService->deleteLog($maintenanceLog->id);

        return $this->success('Maintenance log deleted');
    }

    public function start(MaintenanceLog $maintenanceLog)
    {
        $log = $this->maintenanceLogService->start($maintenanceLog->id);

        return $this->success('Maintenance log started', MaintenanceLogResource::make($log));
    }

    public function complete(Request $request, MaintenanceLog $maintenanceLog)
    {
        $data = $request->validate([
            'completed_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'cost' => ['nullable', 'numeric'],
        ]);

        $log = $this->maintenanceLogService->complete($maintenanceLog->id, $data);

        return $this->success('Maintenance log completed', MaintenanceLogResource::make($log));
    }

    public function approve(MaintenanceLog $maintenanceLog)
    {
        $log = $this->maintenanceLogService->approve($maintenanceLog->id);

        return $this->success('Maintenance log approved', MaintenanceLogResource::make($log));
    }
}

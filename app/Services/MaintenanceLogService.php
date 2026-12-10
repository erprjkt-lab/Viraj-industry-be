<?php

namespace App\Services;

use App\Models\MaintenanceLog;
use App\Repositories\MaintenanceLogRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class MaintenanceLogService
{
    public function __construct(
        protected MaintenanceLogRepository $repo,
        protected FurnaceLogService $furnaceLogService,
    ) {
    }

    public function getLogs(array $filters, int $perPage)
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function getLogById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function createLog(array $data)
    {
        $data['type'] = MaintenanceLog::TYPE_BREAKDOWN;
        $data['status'] = MaintenanceLog::STATUS_OPEN;
        $data['reported_at'] = $data['reported_at'] ?? now();
        $data['created_by'] = Auth::id();
        $data['heat_count'] = $this->furnaceLogService->heatsSinceMaintenance((int) $data['machine_id']);

        return $this->repo->create($data);
    }

    public function updateLog(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteLog(int $id)
    {
        return $this->repo->delete($id);
    }

    public function start(int $id)
    {
        $log = $this->repo->findById($id);
        $this->ensureStatus($log, MaintenanceLog::STATUS_OPEN, 'started');

        return $this->repo->update($id, [
            'started_at' => now(),
            'status' => MaintenanceLog::STATUS_IN_PROGRESS,
            'updated_by' => Auth::id(),
        ]);
    }

    public function complete(int $id, array $data)
    {
        $log = $this->repo->findById($id);
        $this->ensureStatus($log, MaintenanceLog::STATUS_IN_PROGRESS, 'completed');

        $completedAt = isset($data['completed_at']) ? Carbon::parse($data['completed_at']) : now();
        $downtimeMinutes = $log->started_at ? $log->started_at->diffInMinutes($completedAt) : null;

        return $this->repo->update($id, [
            'completed_at' => $completedAt,
            'downtime_minutes' => $downtimeMinutes,
            'description' => $data['description'] ?? $log->description,
            'cost' => $data['cost'] ?? $log->cost,
            'status' => MaintenanceLog::STATUS_COMPLETED,
            'updated_by' => Auth::id(),
        ]);
    }

    public function approve(int $id)
    {
        $log = $this->repo->findById($id);
        $this->ensureStatus($log, MaintenanceLog::STATUS_COMPLETED, 'approved');

        return $this->repo->update($id, [
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'status' => MaintenanceLog::STATUS_APPROVED,
            'updated_by' => Auth::id(),
        ]);
    }

    private function ensureStatus(MaintenanceLog $log, int $expected, string $action): void
    {
        if ($log->status !== $expected) {
            throw ValidationException::withMessages([
                'status' => "This log cannot be {$action} from its current status.",
            ]);
        }
    }
}

<?php

namespace App\Services;

use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceLog;
use App\Repositories\MaintenanceChecklistItemRepository;
use App\Repositories\MaintenanceLogRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceChecklistItemService
{
    public function __construct(
        protected MaintenanceChecklistItemRepository $repo,
        protected MaintenanceLogRepository $logRepo,
        protected FurnaceLogService $furnaceLogService,
    ) {
    }

    public function due(array $filters)
    {
        return $this->repo->dueBefore(now(), $filters);
    }

    public function updateItem(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteItem(int $id)
    {
        return $this->repo->delete($id);
    }

    public function complete(int $itemId, array $data)
    {
        return DB::transaction(function () use ($itemId, $data) {
            $item = $this->repo->findById($itemId);
            $completedAt = isset($data['completed_at']) ? Carbon::parse($data['completed_at']) : now();

            $log = $this->logRepo->create([
                'machine_id' => $item->schedule->machine_id,
                // Read before this (already completed) log exists, or it would reset itself to 0.
                'heat_count' => $this->furnaceLogService->heatsSinceMaintenance((int) $item->schedule->machine_id),
                'checklist_item_id' => $item->id,
                'type' => MaintenanceLog::TYPE_PREVENTIVE,
                'reported_at' => $completedAt,
                'started_at' => $completedAt,
                'completed_at' => $completedAt,
                'performed_by' => $data['performed_by'] ?? Auth::id(),
                'description' => $data['description'] ?? null,
                'measured_value' => $data['measured_value'] ?? null,
                'status' => MaintenanceLog::STATUS_COMPLETED,
                'created_by' => Auth::id(),
            ]);

            $this->repo->update($itemId, [
                'last_done_at' => $completedAt->toDateString(),
                'next_due_at' => $data['next_due_at'] ?? $this->computeNextDue($item, $completedAt),
                'updated_by' => Auth::id(),
            ]);

            return $log->fresh(['machine', 'checklistItem']);
        });
    }

    private function computeNextDue(MaintenanceChecklistItem $item, Carbon $from): string
    {
        return match ($item->frequency_unit) {
            MaintenanceChecklistItem::UNIT_DAYS => $from->copy()->addDays($item->frequency_value)->toDateString(),
            MaintenanceChecklistItem::UNIT_WEEKS => $from->copy()->addWeeks($item->frequency_value)->toDateString(),
            MaintenanceChecklistItem::UNIT_MONTHS => $from->copy()->addMonths($item->frequency_value)->toDateString(),
            default => throw ValidationException::withMessages([
                'next_due_at' => "This checklist item is tracked in run-hours — pass 'next_due_at' explicitly when completing it.",
            ]),
        };
    }
}

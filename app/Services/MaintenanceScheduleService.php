<?php

namespace App\Services;

use App\Repositories\MaintenanceChecklistItemRepository;
use App\Repositories\MaintenanceScheduleRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MaintenanceScheduleService
{
    public function __construct(
        protected MaintenanceScheduleRepository $repo,
        protected MaintenanceChecklistItemRepository $itemRepo,
    ) {
    }

    public function getSchedules(array $filters, int $perPage)
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function getScheduleById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function createSchedule(array $data)
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $data['created_by'] = Auth::id();
            $schedule = $this->repo->create($data);

            foreach ($items as $index => $item) {
                $this->itemRepo->create([
                    'schedule_id' => $schedule->id,
                    'item_text' => $item['item_text'],
                    'frequency_value' => $item['frequency_value'],
                    'frequency_unit' => $item['frequency_unit'],
                    'next_due_at' => $item['next_due_at'],
                    'sequence_no' => $item['sequence_no'] ?? $index,
                    'created_by' => Auth::id(),
                ]);
            }

            return $this->repo->findById($schedule->id);
        });
    }

    public function updateSchedule(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $data['updated_by'] = Auth::id();
            $this->repo->update($id, $data);

            if ($items !== null) {
                foreach ($items as $index => $item) {
                    if (! empty($item['id'])) {
                        $this->itemRepo->update($item['id'], [
                            'item_text' => $item['item_text'],
                            'frequency_value' => $item['frequency_value'],
                            'frequency_unit' => $item['frequency_unit'],
                            'next_due_at' => $item['next_due_at'],
                            'sequence_no' => $item['sequence_no'] ?? $index,
                            'updated_by' => Auth::id(),
                        ]);
                    } else {
                        $this->itemRepo->create([
                            'schedule_id' => $id,
                            'item_text' => $item['item_text'],
                            'frequency_value' => $item['frequency_value'],
                            'frequency_unit' => $item['frequency_unit'],
                            'next_due_at' => $item['next_due_at'],
                            'sequence_no' => $item['sequence_no'] ?? $index,
                            'created_by' => Auth::id(),
                        ]);
                    }
                }
            }

            return $this->repo->findById($id);
        });
    }

    public function deleteSchedule(int $id)
    {
        return $this->repo->delete($id);
    }
}

<?php

namespace App\Repositories;

use App\Models\MaintenanceChecklistItem;
use Carbon\Carbon;

class MaintenanceChecklistItemRepository
{
    protected $model;

    public function __construct(MaintenanceChecklistItem $model)
    {
        $this->model = $model;
    }

    public function findBySchedule(int $scheduleId)
    {
        return $this->model->where('schedule_id', $scheduleId)->orderBy('sequence_no')->get();
    }

    public function findById(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh();
    }

    public function update(int $id, array $data)
    {
        $item = $this->findById($id);
        $item->update($data);

        return $item->fresh();
    }

    public function delete(int $id)
    {
        $item = $this->findById($id);

        return $item->delete();
    }

    public function dueBefore(?Carbon $date = null, array $filters = [])
    {
        $date ??= now();

        $query = $this->model->with(['schedule.machine'])
            ->where('next_due_at', '<=', $date->toDateString());

        if (! empty($filters['machine_id'])) {
            $query->whereHas('schedule', function ($q) use ($filters) {
                $q->where('machine_id', $filters['machine_id']);
            });
        }

        return $query->orderBy('next_due_at')->get();
    }
}

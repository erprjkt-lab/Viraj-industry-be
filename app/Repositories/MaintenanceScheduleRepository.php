<?php

namespace App\Repositories;

use App\Models\MaintenanceSchedule;

class MaintenanceScheduleRepository
{
    protected $model;

    public function __construct(MaintenanceSchedule $model)
    {
        $this->model = $model;
    }

    public function paginate(array $filters, int $perPage)
    {
        $query = $this->model->with(['machine', 'assignee', 'items']);

        if (! empty($filters['machine_id'])) {
            $query->where('machine_id', $filters['machine_id']);
        }

        if (array_key_exists('status', $filters) && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id)
    {
        return $this->model->with(['machine', 'assignee', 'items'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $schedule = $this->model->create($data);

        return $schedule->fresh(['machine', 'assignee', 'items']);
    }

    public function update(int $id, array $data)
    {
        $schedule = $this->model->findOrFail($id);
        $schedule->update($data);

        return $schedule->fresh(['machine', 'assignee', 'items']);
    }

    public function delete(int $id)
    {
        $schedule = $this->model->findOrFail($id);

        return $schedule->delete();
    }
}

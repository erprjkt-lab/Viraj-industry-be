<?php

namespace App\Repositories;

use App\Models\MaintenanceLog;

class MaintenanceLogRepository
{
    protected $model;

    public function __construct(MaintenanceLog $model)
    {
        $this->model = $model;
    }

    public function paginate(array $filters, int $perPage)
    {
        $query = $this->model->with(['machine', 'checklistItem', 'performedBy', 'approvedBy']);

        if (! empty($filters['machine_id'])) {
            $query->where('machine_id', $filters['machine_id']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (array_key_exists('status', $filters) && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('reported_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('reported_at', '<=', $filters['to_date']);
        }

        return $query->latest('reported_at')->paginate($perPage);
    }

    public function findById(int $id)
    {
        return $this->model->with(['machine', 'checklistItem', 'performedBy', 'approvedBy'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $log = $this->model->create($data);

        return $log->fresh(['machine', 'checklistItem', 'performedBy', 'approvedBy']);
    }

    public function update(int $id, array $data)
    {
        $log = $this->model->findOrFail($id);
        $log->update($data);

        return $log->fresh(['machine', 'checklistItem', 'performedBy', 'approvedBy']);
    }

    public function delete(int $id)
    {
        $log = $this->model->findOrFail($id);

        return $log->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\RejectionReason;

class RejectionReasonRepository
{
    protected $model;

    public function __construct(RejectionReason $model)
    {
        $this->model = $model;
    }

    public function create(array $data): RejectionReason
    {
        return $this->model->create($data)->fresh();
    }

    public function findById(int $id): RejectionReason
    {
        return $this->model->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        return $this->model->query()
            ->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['search']), fn ($q) => $q->where(function ($q2) use ($filters) {
                $q2->where('reason', 'like', "%{$filters['search']}%")
                    ->orWhere('code', 'like', "%{$filters['search']}%");
            }))
            ->latest()
            ->paginate($perPage);
    }

    public function update(int $id, array $data): RejectionReason
    {
        $reason = $this->findById($id);
        $reason->update($data);

        return $reason;
    }

    public function delete(int $id): void
    {
        $this->findById($id)->delete();
    }
}

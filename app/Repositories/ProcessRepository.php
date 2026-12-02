<?php

namespace App\Repositories;

use App\Models\Process;

class ProcessRepository
{
    protected $model;

    public function __construct(Process $model)
    {
        $this->model = $model;
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh();
    }

    public function findById(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function findAll(int $perPage = 15, ?int $status = null, ?string $search = null)
    {
        return $this->model->query()
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when(! empty($search), fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('process_name', 'like', "%{$search}%")
                    ->orWhere('process_code', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate($perPage);
    }

    public function update(int $id, array $data)
    {
        $process = $this->findById($id);
        $process->update($data);

        return $process;
    }

    public function delete(int $id)
    {
        $process = $this->findById($id);

        return $process->delete();
    }
}

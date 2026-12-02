<?php

namespace App\Repositories;

use App\Models\HsnCode;

class HsnCodeRepository
{
    protected $model;

    public function __construct(HsnCode $model)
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

    public function findAll(int $perPage = 15, ?string $search = null)
    {
        return $this->model->query()
            ->when(! empty($search), fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('hsn', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate($perPage);
    }

    public function update(int $id, array $data)
    {
        $hsnCode = $this->findById($id);
        $hsnCode->update($data);

        return $hsnCode;
    }

    public function delete(int $id)
    {
        $hsnCode = $this->findById($id);

        return $hsnCode->delete();
    }
}

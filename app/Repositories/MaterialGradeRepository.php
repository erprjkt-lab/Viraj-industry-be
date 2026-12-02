<?php

namespace App\Repositories;

use App\Models\MaterialGrade;

class MaterialGradeRepository
{
    protected $model;

    public function __construct(MaterialGrade $model)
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
            ->when(! empty($search), fn ($q) => $q->where('material_grade', 'like', "%{$search}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function update(int $id, array $data)
    {
        $materialGrade = $this->findById($id);
        $materialGrade->update($data);

        return $materialGrade;
    }

    public function delete(int $id)
    {
        $materialGrade = $this->findById($id);

        return $materialGrade->delete();
    }
}

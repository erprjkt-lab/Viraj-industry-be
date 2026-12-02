<?php

namespace App\Repositories;

use App\Models\LabourCost;

class LabourCostRepository
{
    protected $model;

    public function __construct(LabourCost $model)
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

    public function findAll(int $perPage = 15, ?string $search = null, ?int $year = null, ?string $month = null)
    {
        return $this->model->query()
            ->when(! empty($search), fn ($q) => $q->where('month', 'like', "%{$search}%"))
            ->when(! empty($year), fn ($q) => $q->where('year', $year))
            ->when(! empty($month), fn ($q) => $q->where('month', $month))
            ->orderByDesc('year')
            ->orderByDesc('entry_date')
            ->latest('id')
            ->paginate($perPage);
    }

    public function update(int $id, array $data)
    {
        $labourCost = $this->findById($id);
        $labourCost->update($data);

        return $labourCost;
    }

    public function delete(int $id)
    {
        $labourCost = $this->findById($id);

        return $labourCost->delete();
    }
}

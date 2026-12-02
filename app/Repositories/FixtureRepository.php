<?php

namespace App\Repositories;

use App\Models\Fixture;

class FixtureRepository
{
    protected $model;

    public function __construct(Fixture $model)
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
            ->when(! empty($search), fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function update(int $id, array $data)
    {
        $fixture = $this->findById($id);
        $fixture->update($data);

        return $fixture;
    }

    public function delete(int $id)
    {
        $fixture = $this->findById($id);

        return $fixture->delete();
    }
}

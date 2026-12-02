<?php

namespace App\Repositories;

use App\Models\Location;

class LocationRepository
{
    protected $model;

    public function __construct(Location $model)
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

    public function findAll(?int $parentId, bool $rootOnly, int $perPage = 15, ?string $search = null, ?bool $activeOnly = null)
    {
        $query = $this->model->newQuery()->with('parent');

        if ($rootOnly) {
            $query->whereNull('parent_location_id');
        } elseif ($parentId !== null) {
            $query->where('parent_location_id', $parentId);
        }

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findTreeFrom(int $id)
    {
        return $this->model->with('childrenRecursive')->findOrFail($id);
    }

    public function update(int $id, array $data)
    {
        $location = $this->findById($id);
        $location->update($data);

        return $location;
    }

    public function hasChildren(int $id): bool
    {
        return $this->model->where('parent_location_id', $id)->exists();
    }

    public function delete(int $id)
    {
        $location = $this->findById($id);

        return $location->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\ItemCategory;

class ItemCategoryRepository
{
    protected $model;

    public function __construct(ItemCategory $model)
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

    public function findAll(?int $parentId, int $perPage = 15, ?string $search = null)
    {
        $query = $this->model->query()->with('parent');

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findTree()
    {
        return $this->model->whereNull('parent_id')
            ->with('childrenRecursive')
            ->latest()
            ->get();
    }

    public function update(int $id, array $data)
    {
        $category = $this->findById($id);
        $category->update($data);

        return $category;
    }

    public function delete(int $id)
    {
        $category = $this->findById($id);

        return $category->delete();
    }

    public function hasChildren(int $id): bool
    {
        return $this->model->where('parent_id', $id)->exists();
    }
}

<?php

namespace App\Repositories;

use App\Models\ItemMaster;

class ItemRepository
{
    protected $model;

    public function __construct(ItemMaster $model)
    {
        $this->model = $model;
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh(['party', 'category', 'uom', 'alternateUom', 'materialGrade']);
    }

    public function findById(int $id, ?int $itemType = null)
    {
        $query = $this->model->with(['party', 'category', 'uom', 'alternateUom', 'materialGrade']);
        if ($itemType) {
            $query->where('item_type', $itemType);
        }
        return $query->findOrFail($id);
    }

    public function findAll(?int $itemType = null, int $perPage = 15, ?string $search = null)
    {
        $query = $this->model->with(['party', 'category', 'uom', 'alternateUom', 'materialGrade']);
        if ($itemType) {
            $query->where('item_type', $itemType);
        }
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%");
            });
        }
        return $query->latest('id')->paginate($perPage);
    }

    // Combined item picker: one call across several item types (e.g. FG+RM+Consumable)
    // instead of the 3 separate per-type requests the item pickers used to make.
    public function findAllByTypes(array $itemTypes, int $perPage = 15, ?string $search = null)
    {
        $query = $this->model->with(['party', 'category', 'uom', 'alternateUom', 'materialGrade']);
        if (! empty($itemTypes)) {
            $query->whereIn('item_type', $itemTypes);
        }
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%");
            });
        }
        return $query->latest('id')->paginate($perPage);
    }

    public function update(int $id, array $data, ?int $itemType = null)
    {
        $item = $this->findById($id, $itemType);
        $item->update($data);
        return $item->fresh(['party', 'category', 'uom', 'alternateUom', 'materialGrade']);
    }

    public function delete(int $id, ?int $itemType = null)
    {
        $item = $this->findById($id, $itemType);
        return $item->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\ItemCostingItem;

class ItemCostingItemRepository
{
    protected $model;

    public function __construct(ItemCostingItem $model)
    {
        $this->model = $model;
    }

    public function findByCosting(int $costingId)
    {
        return $this->model->where('costing_id', $costingId)->orderBy('sequence_no')->get();
    }

    public function findById(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh();
    }

    public function update(int $id, array $data)
    {
        $item = $this->findById($id);
        $item->update($data);

        return $item->fresh();
    }

    public function delete(int $id)
    {
        $item = $this->findById($id);

        return $item->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\ItemBom;

class ItemBomRepository
{
    protected $model;

    public function __construct(ItemBom $model)
    {
        $this->model = $model;
    }

    public function findByItem(int $itemId)
    {
        return $this->model->with(['item', 'component', 'uom'])
            ->where('item_id', $itemId)
            ->latest()
            ->get();
    }

    public function findById(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh(['item', 'component', 'uom']);
    }

    public function update(int $id, array $data)
    {
        $bomLine = $this->findById($id);
        $bomLine->update($data);

        return $bomLine->fresh(['item', 'component', 'uom']);
    }

    public function delete(int $id)
    {
        $bomLine = $this->findById($id);

        return $bomLine->delete();
    }

    public function activeComponentIds(int $itemId): array
    {
        return $this->model->where('item_id', $itemId)
            ->where('status', 1)
            ->pluck('component_item_id')
            ->all();
    }
}

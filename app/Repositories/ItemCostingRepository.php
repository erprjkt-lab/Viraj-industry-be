<?php

namespace App\Repositories;

use App\Models\ItemCosting;

class ItemCostingRepository
{
    protected $model;

    public function __construct(ItemCosting $model)
    {
        $this->model = $model;
    }

    public function paginate(int $perPage = 15, ?string $search = null, ?int $itemId = null)
    {
        return $this->model->query()
            ->with(['item', 'items'])
            ->when(! empty($search), fn ($q) => $q->whereHas('item', fn ($iq) => $iq->where('item_name', 'like', "%{$search}%")
                ->orWhere('item_code', 'like', "%{$search}%")))
            ->when(! empty($itemId), fn ($q) => $q->where('item_id', $itemId))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id)
    {
        return $this->model->with(['item', 'items'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $costing = $this->model->create($data);

        return $costing->fresh(['item', 'items']);
    }

    public function update(int $id, array $data)
    {
        $costing = $this->model->findOrFail($id);
        $costing->update($data);

        return $costing->fresh(['item', 'items']);
    }

    public function delete(int $id)
    {
        $costing = $this->model->findOrFail($id);

        return $costing->delete();
    }
}

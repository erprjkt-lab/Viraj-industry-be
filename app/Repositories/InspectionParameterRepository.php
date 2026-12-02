<?php

namespace App\Repositories;

use App\Models\InspectionParameter;
use App\Models\ItemProcessRoute;

class InspectionParameterRepository
{
    protected $model;

    public function __construct(InspectionParameter $model)
    {
        $this->model = $model;
    }

    public function create(array $data): InspectionParameter
    {
        return $this->model->create($data)->fresh();
    }

    public function findById(int $id): InspectionParameter
    {
        return $this->model->with(['item', 'process'])->findOrFail($id);
    }

    public function findByItem(int $itemId, array $filters = [])
    {
        $routeProcessIds = ItemProcessRoute::where('item_id', $itemId)
            ->where('status', 1)
            ->pluck('process_id');

        $query = $this->model->with('process')
            ->where('item_id', $itemId);

        // Only narrow by route once the item actually has one configured — a
        // parameter tied to a real process_id must never be hidden just because
        // no route (or not yet this process's route step) exists for the item.
        if ($routeProcessIds->isNotEmpty()) {
            $query->where(function ($q) use ($routeProcessIds) {
                $q->whereNull('process_id')->orWhereIn('process_id', $routeProcessIds);
            });
        }

        if (! empty($filters['process_id'])) {
            $query->where('process_id', $filters['process_id']);
        }

        if (isset($filters['param_type'])) {
            $query->where('param_type', $filters['param_type']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->get();
    }

    public function update(int $id, array $data): InspectionParameter
    {
        $parameter = $this->findById($id);
        $parameter->update($data);

        return $parameter;
    }

    public function delete(int $id): void
    {
        $this->findById($id)->delete();
    }
}

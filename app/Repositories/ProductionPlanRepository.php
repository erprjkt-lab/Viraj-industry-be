<?php

namespace App\Repositories;

use App\Models\ProductionPlan;
use App\Services\DocumentSequenceService;

class ProductionPlanRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['item'];

    public function __construct(ProductionPlan $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): ProductionPlan
    {
        $data['plan_number'] = $this->nextPlanNumber();
        $plan = $this->model->create($data);

        return $plan->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): ProductionPlan
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $data): ProductionPlan
    {
        $plan = $this->findById($id);
        $plan->update($data);

        return $plan->fresh(self::EAGER_LOADS);
    }

    public function delete(int $id): void
    {
        $this->findById($id)->delete();
    }

    protected function nextPlanNumber(): string
    {
        return $this->sequences->next('production_plan', 'PP-', 4);
    }
}

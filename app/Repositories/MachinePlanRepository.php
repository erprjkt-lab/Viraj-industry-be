<?php

namespace App\Repositories;

use App\Models\MachinePlan;

class MachinePlanRepository
{
    protected $model;

    const EAGER_LOADS = ['machine', 'process'];

    public function __construct(MachinePlan $model)
    {
        $this->model = $model;
    }

    public function create(array $data): MachinePlan
    {
        $plan = $this->model->create($data);

        return $plan->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): MachinePlan
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('job_card_id', $jobCardId)
            ->orderBy('sequence_no')
            ->get();
    }

    public function update(int $id, array $data): MachinePlan
    {
        $plan = $this->findById($id);
        $plan->update($data);

        return $plan->fresh(self::EAGER_LOADS);
    }
}

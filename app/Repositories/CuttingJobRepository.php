<?php

namespace App\Repositories;

use App\Models\CuttingJob;

class CuttingJobRepository
{
    protected $model;

    const EAGER_LOADS = ['rawItem', 'storeLocation', 'logs'];

    public function __construct(CuttingJob $model)
    {
        $this->model = $model;
    }

    public function create(array $data): CuttingJob
    {
        $job = $this->model->create($data);

        return $job->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): CuttingJob
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('job_card_id', $jobCardId)
            ->latest('created_at')
            ->get();
    }

    public function update(int $id, array $data): CuttingJob
    {
        $job = $this->findById($id);
        $job->update($data);

        return $job->fresh(self::EAGER_LOADS);
    }

    public function incrementCutQty(int $id, float $qty): void
    {
        $this->model->whereKey($id)->increment('cut_qty', $qty);
    }

    public function decrementCutQty(int $id, float $qty): void
    {
        $this->model->whereKey($id)->decrement('cut_qty', $qty);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\CuttingLog;

class CuttingLogRepository
{
    protected $model;

    public function __construct(CuttingLog $model)
    {
        $this->model = $model;
    }

    public function create(array $data): CuttingLog
    {
        $log = $this->model->create($data);

        return $log->fresh('operator');
    }

    public function findByCuttingJob(int $cuttingJobId)
    {
        return $this->model->with('operator')
            ->where('cutting_job_id', $cuttingJobId)
            ->latest()
            ->get();
    }

    public function findById(int $id): CuttingLog
    {
        return $this->model->with('operator')->findOrFail($id);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

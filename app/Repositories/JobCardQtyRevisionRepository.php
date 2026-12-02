<?php

namespace App\Repositories;

use App\Models\JobCardQtyRevision;

class JobCardQtyRevisionRepository
{
    protected $model;

    public function __construct(JobCardQtyRevision $model)
    {
        $this->model = $model;
    }

    public function create(array $data): JobCardQtyRevision
    {
        return $this->model->create($data);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with('revisedByEmployee')
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->get();
    }

    public function findById(int $id): JobCardQtyRevision
    {
        return $this->model->with('revisedByEmployee')->findOrFail($id);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\MaterialIssue;

class MaterialIssueRepository
{
    protected $model;

    const EAGER_LOADS = ['requirement.component', 'storeLocation', 'issuedByEmployee'];

    public function __construct(MaterialIssue $model)
    {
        $this->model = $model;
    }

    public function create(array $data): MaterialIssue
    {
        $issue = $this->model->create($data);

        return $issue->fresh(self::EAGER_LOADS);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->whereHas('requirement', fn ($q) => $q->where('job_card_id', $jobCardId))
            ->latest()
            ->get();
    }

    public function findById(int $id): MaterialIssue
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function sumIssuedForBatch(int $requirementId, string $batchNo, string $heatNo): float
    {
        return (float) $this->model
            ->where('job_card_bom_requirement_id', $requirementId)
            ->where('batch_no', $batchNo)
            ->where('heat_no', $heatNo)
            ->sum('issued_qty');
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

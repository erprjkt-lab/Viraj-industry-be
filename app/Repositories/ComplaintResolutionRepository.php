<?php

namespace App\Repositories;

use App\Models\ComplaintResolution;

class ComplaintResolutionRepository
{
    protected $model;

    const EAGER_LOADS = ['resolvedByEmployee'];

    public function __construct(ComplaintResolution $model)
    {
        $this->model = $model;
    }

    public function create(array $data): ComplaintResolution
    {
        $resolution = $this->model->create($data);

        return $resolution->fresh(self::EAGER_LOADS);
    }

    public function findByComplaint(int $customerComplaintId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('customer_complaint_id', $customerComplaintId)
            ->latest()
            ->get();
    }

    public function existsForComplaint(int $customerComplaintId): bool
    {
        return $this->model->where('customer_complaint_id', $customerComplaintId)->exists();
    }
}

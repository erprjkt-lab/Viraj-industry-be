<?php

namespace App\Repositories;

use App\Models\InspectionReading;

class InspectionReadingRepository
{
    protected $model;

    const EAGER_LOADS = ['parameter', 'inspectedByEmployee'];

    public function __construct(InspectionReading $model)
    {
        $this->model = $model;
    }

    public function create(array $data): InspectionReading
    {
        $reading = $this->model->create($data);

        return $reading->fresh(self::EAGER_LOADS);
    }

    public function findByReport(int $reportId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('inspection_report_id', $reportId)
            ->latest()
            ->get();
    }
}

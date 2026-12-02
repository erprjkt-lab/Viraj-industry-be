<?php

namespace App\Repositories;

use App\Models\InspectionReport;
use App\Services\DocumentSequenceService;

class InspectionReportRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['item', 'process', 'grnItem', 'approvedByEmployee', 'readings.parameter'];

    public function __construct(InspectionReport $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): InspectionReport
    {
        $data['report_number'] = $this->nextReportNumber();
        $report = $this->model->create($data);

        return $report->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): InspectionReport
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->get();
    }

    public function findByGrnItem(int $grnItemId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('grn_item_id', $grnItemId)
            ->latest()
            ->get();
    }

    public function update(int $id, array $data): InspectionReport
    {
        $report = $this->findById($id);
        $report->update($data);

        return $report->fresh(self::EAGER_LOADS);
    }

    protected function nextReportNumber(): string
    {
        return $this->sequences->next('inspection_report', 'IR-', 4);
    }
}

<?php

namespace App\Services;

use App\Models\InspectionParameter;
use App\Models\InspectionReading;
use App\Models\InspectionReport;
use App\Repositories\InspectionReadingRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class InspectionReadingService
{
    public function __construct(protected InspectionReadingRepository $repo)
    {
    }

    public function addReading(int $reportId, array $data): InspectionReading
    {
        $report = InspectionReport::findOrFail($reportId);

        if ($report->status !== InspectionReport::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'inspection_report_id' => 'Readings can only be added before the report is approved.',
            ]);
        }

        $parameter = InspectionParameter::findOrFail($data['parameter_id']);
        $measuredValue = (float) $data['measured_value'];
        $toleranceMin = $parameter->min !== null ? (float) $parameter->min : null;
        $toleranceMax = $parameter->max !== null ? (float) $parameter->max : null;

        $result = InspectionReading::RESULT_PASS;

        if (($toleranceMin !== null && $measuredValue < $toleranceMin)
            || ($toleranceMax !== null && $measuredValue > $toleranceMax)) {
            $result = InspectionReading::RESULT_FAIL;
        }

        return $this->repo->create([
            'inspection_report_id' => $report->id,
            'parameter_id' => $parameter->id,
            'reading_date' => $data['reading_date'] ?? now()->toDateString(),
            'inspected_by' => Auth::id(),
            'measured_value' => $measuredValue,
            'tolerance_min' => $toleranceMin,
            'tolerance_max' => $toleranceMax,
            'result' => $result,
        ]);
    }

    public function getReadingsForReport(int $reportId)
    {
        return $this->repo->findByReport($reportId);
    }
}

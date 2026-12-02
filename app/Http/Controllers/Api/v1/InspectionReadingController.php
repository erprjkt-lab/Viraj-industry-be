<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\InspectionReadingResource;
use App\Models\InspectionReport;
use App\Services\InspectionReadingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class InspectionReadingController extends ApiController
{
    // Readings belong to an InspectionReport, which is IPR/FIR/IIR depending
    // on its own report_type — gate per that, same as InspectionReportController.
    public function __construct(private InspectionReadingService $inspectionReadingService)
    {
    }

    public function index(InspectionReport $inspectionReport)
    {
        $this->authorizeType('read', $inspectionReport->report_type);

        $readings = $this->inspectionReadingService->getReadingsForReport($inspectionReport->id);

        return $this->success('Inspection readings retrieved', InspectionReadingResource::collection($readings));
    }

    public function store(Request $request, InspectionReport $inspectionReport)
    {
        $this->authorizeType('write', $inspectionReport->report_type);

        $data = $request->validate([
            'parameter_id' => ['required', 'integer', 'exists:inspection_parameters,id'],
            'reading_date' => ['nullable', 'date'],
            'measured_value' => ['required', 'numeric'],
        ]);

        $reading = $this->inspectionReadingService->addReading($inspectionReport->id, $data);

        return $this->created('Inspection reading recorded', InspectionReadingResource::make($reading));
    }

    protected function authorizeType(string $action, int $reportType): void
    {
        $moduleKey = InspectionReport::MODULE_KEY_BY_TYPE[$reportType] ?? null;

        if (! $moduleKey || ! Gate::allows("{$action} {$moduleKey}")) {
            $label = InspectionReport::REPORT_TYPE_LABELS[$reportType] ?? 'report';

            throw new AccessDeniedHttpException("You do not have permission to {$action} {$label} reports.");
        }
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\InspectionParameterResource;
use App\Http\Resources\InspectionReportResource;
use App\Models\GrnItem;
use App\Models\InspectionReport;
use App\Models\JobCard;
use App\Services\InspectionReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class InspectionReportController extends ApiController
{
    // IPR/FIR/IIR share this one controller/table (distinguished by
    // report_type), so permission is checked per report_type here rather
    // than via route-level middleware — see InspectionReport::MODULE_KEY_BY_TYPE.
    public function __construct(private InspectionReportService $inspectionReportService)
    {
    }

    public function index(JobCard $jobCard)
    {
        $reports = $this->inspectionReportService->getReportsForJobCard($jobCard->id);

        // IPR/FIR share this listing endpoint — only return the types this
        // employee actually has read access to, rather than all-or-nothing.
        $reports = $reports->filter(fn ($report) => $this->can('read', $report->report_type))->values();

        return $this->success('Inspection reports retrieved', InspectionReportResource::collection($reports));
    }

    public function worklist(Request $request)
    {
        $data = $request->validate([
            'report_type' => ['required', 'integer', 'in:1,2'],
        ]);

        $this->authorizeType('read', $data['report_type']);

        $rows = $this->inspectionReportService->getWorklist($data['report_type']);

        return $this->success('Inspection worklist retrieved', $rows);
    }

    public function indexForGrnItem(GrnItem $grnItem)
    {
        $this->authorizeType('read', InspectionReport::REPORT_TYPE_INCOMING);

        $reports = $this->inspectionReportService->getReportsForGrnItem($grnItem->id);

        return $this->success('Incoming inspection reports retrieved', InspectionReportResource::collection($reports));
    }

    public function show(InspectionReport $inspectionReport)
    {
        $this->authorizeType('read', $inspectionReport->report_type);

        $report = $this->inspectionReportService->getReportById($inspectionReport->id);

        return $this->success('Inspection report retrieved', InspectionReportResource::make($report));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'report_type' => ['nullable', 'integer', 'in:1,2'],
            'process_id' => ['required', 'integer', 'exists:processes,id'],
            'report_date' => ['nullable', 'date'],
            'item_revision' => ['nullable', 'string', 'max:20'],
            'sampling_qty' => ['nullable', 'integer', 'min:1'],
            'ok_qty' => ['nullable', 'numeric', 'min:0'],
            'rejected_qty' => ['nullable', 'numeric', 'min:0'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'readings' => ['nullable', 'array'],
            'readings.*.parameter_id' => ['required_with:readings', 'integer', 'exists:inspection_parameters,id'],
            'readings.*.reading_date' => ['nullable', 'date'],
            'readings.*.measured_value' => ['required_with:readings', 'numeric'],
        ]);

        $this->authorizeType('write', $data['report_type'] ?? InspectionReport::REPORT_TYPE_FINAL);

        $report = $this->inspectionReportService->createReport($jobCard->id, $data);

        return $this->created('Inspection report created', InspectionReportResource::make($report));
    }

    public function storeIncoming(Request $request, GrnItem $grnItem)
    {
        $this->authorizeType('write', InspectionReport::REPORT_TYPE_INCOMING);

        $data = $request->validate([
            'report_date' => ['nullable', 'date'],
            'item_revision' => ['nullable', 'string', 'max:20'],
            'sampling_qty' => ['nullable', 'integer', 'min:1'],
            'ok_qty' => ['nullable', 'numeric', 'min:0'],
            'rejected_qty' => ['nullable', 'numeric', 'min:0'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'readings' => ['nullable', 'array'],
            'readings.*.parameter_id' => ['required_with:readings', 'integer', 'exists:inspection_parameters,id'],
            'readings.*.reading_date' => ['nullable', 'date'],
            'readings.*.measured_value' => ['required_with:readings', 'numeric'],
        ]);

        $report = $this->inspectionReportService->createIncomingReport($grnItem->id, $data);

        return $this->created('Incoming inspection report created', InspectionReportResource::make($report));
    }

    public function approve(InspectionReport $inspectionReport)
    {
        $this->authorizeType('approve', $inspectionReport->report_type);

        $report = $this->inspectionReportService->approve($inspectionReport->id);

        return $this->success('Inspection report approved', InspectionReportResource::make($report));
    }

    public function fillableParameters(InspectionReport $inspectionReport)
    {
        $this->authorizeType('read', $inspectionReport->report_type);

        $parameters = $this->inspectionReportService->getFillableParameters($inspectionReport->id);
        $inspectionReport->loadMissing('grnItem');

        return $this->success('Fillable parameters retrieved', [
            'grn_received_qty' => $inspectionReport->grnItem?->received_qty !== null ? (float) $inspectionReport->grnItem->received_qty : null,
            'grn_accepted_qty' => $inspectionReport->grnItem?->accepted_qty !== null ? (float) $inspectionReport->grnItem->accepted_qty : null,
            'parameters' => InspectionParameterResource::collection($parameters),
        ]);
    }

    public function pdf(InspectionReport $inspectionReport)
    {
        $this->authorizeType('read', $inspectionReport->report_type);

        $report = $this->inspectionReportService->getReportById($inspectionReport->id);
        $report->load(['jobCard', 'grnItem.grn.supplier']);

        return Pdf::loadView('pdf.inspection-report', ['report' => $report])
            ->download("{$report->report_number}.pdf");
    }

    protected function can(string $action, int $reportType): bool
    {
        $moduleKey = InspectionReport::MODULE_KEY_BY_TYPE[$reportType] ?? null;

        return $moduleKey && Auth::user()?->can("{$action} {$moduleKey}");
    }

    protected function authorizeType(string $action, int $reportType): void
    {
        if (! $this->can($action, $reportType)) {
            $label = InspectionReport::REPORT_TYPE_LABELS[$reportType] ?? 'report';

            throw new AccessDeniedHttpException("You do not have permission to {$action} {$label} reports.");
        }
    }
}

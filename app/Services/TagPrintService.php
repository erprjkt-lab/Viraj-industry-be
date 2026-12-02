<?php

namespace App\Services;

use App\Models\GrnItem;
use App\Models\InspectionReport;
use App\Models\JobCard;
use App\Models\JobCardChallanItem;
use App\Models\JobCardMovement;
use App\Models\Location;
use App\Models\MaterialIssue;
use App\Models\ProcessLog;
use App\Models\ProductionReceipt;
use App\Models\Rejection;
use Barryvdh\DomPDF\Facade\Pdf;

// One method per tag kind — each builds the view data the shared
// pdf/tags/tag.blade.php partial expects (title, sub, up to 4 fields,
// optional performedBy/status) and renders it at its native 90x56mm size.
class TagPrintService
{
    public function __construct(protected QrCodeService $qrCodeService)
    {
    }

    public function grnBatch(GrnItem $item)
    {
        $item->load(['item', 'grn.supplier']);

        return $this->render([
            'kindLabel' => 'GRN Batch',
            'stripeColor' => '#1f3a5f',
            'title' => $item->item?->item_name ?? '—',
            'sub' => ($item->grn?->grn_no ?? '—') . ' · ' . ($item->grn?->supplier?->party_name ?? ''),
            'fields' => [
                ['label' => 'Batch No.', 'value' => $item->batch_no ?: '—'],
                ['label' => 'Qty', 'value' => rtrim(rtrim((string) $item->received_qty, '0'), '.')],
                ['label' => 'Received', 'value' => $item->grn?->grn_date?->format('d M y') ?? '—'],
                ['label' => 'Location', 'value' => $item->location_id ? optional(Location::find($item->location_id))->name : '—'],
            ],
            'docNo' => ($item->grn?->grn_no ?? 'GRN') . '-' . $item->id,
            'qrValue' => route('pdf.tags.grn-batch', $item->id),
        ]);
    }

    public function jobCardTravel(JobCard $jobCard)
    {
        $jobCard->load(['item', 'currentProcess', 'routes.process']);
        $currentRoute = $jobCard->routes->firstWhere('process_id', $jobCard->current_process_id);
        $totalSteps = $jobCard->routes->count();

        return $this->render([
            'kindLabel' => 'Travel',
            'stripeColor' => '#2f6b4f',
            'title' => $jobCard->item?->item_name ?? '—',
            'sub' => $jobCard->job_card_number . ' · ' . ($jobCard->currentProcess?->process_name ?? '—'),
            'fields' => [
                ['label' => 'Qty', 'value' => rtrim(rtrim((string) $jobCard->ordered_qty, '0'), '.')],
                ['label' => 'Route Step', 'value' => $currentRoute ? "{$currentRoute->sequence_no} of {$totalSteps}" : '—'],
                ['label' => 'Target', 'value' => $jobCard->target_date?->format('d M y') ?? '—'],
                ['label' => 'Status', 'value' => $this->jobCardStatusLabel($jobCard->status)],
            ],
            'docNo' => $jobCard->job_card_number,
            'qrValue' => route('pdf.tags.job-card-travel', $jobCard->id),
        ]);
    }

    public function jobCardMovement(JobCardMovement $movement)
    {
        $movement->load(['jobCard', 'fromProcess', 'toProcess', 'movedByEmployee']);

        return $this->render([
            'kindLabel' => 'Movement',
            'stripeColor' => '#5a5590',
            'title' => ($movement->fromProcess?->process_name ?? '—') . ' → ' . ($movement->toProcess?->process_name ?? 'Store'),
            'sub' => ($movement->jobCard?->job_card_number ?? '—') . ' · Movement #' . $movement->id,
            'fields' => [
                ['label' => 'Moved Qty', 'value' => rtrim(rtrim((string) $movement->moved_qty, '0'), '.')],
                ['label' => 'Rework', 'value' => $movement->is_rework ? 'Yes' : 'No'],
            ],
            'performedBy' => [
                'type' => 'inhouse',
                'name' => $movement->movedByEmployee?->employee_name ?? $movement->movedByEmployee?->name ?? '—',
                'role' => 'Moved By',
            ],
            'docNo' => 'MOV-' . str_pad((string) $movement->id, 4, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.job-card-movement', $movement->id),
        ]);
    }

    public function processLog(ProcessLog $log)
    {
        $log->load(['jobCard', 'process', 'operator', 'processorEmployee', 'processorParty', 'shift']);
        $isOutsourced = (int) $log->performed_by_type === ProcessLog::TYPE_OUTSOURCED;

        return $this->render([
            'kindLabel' => 'Log Entry',
            'stripeColor' => '#1f3a5f',
            'title' => ($log->process?->process_name ?? '—') . ($log->shift ? ' — ' . $log->shift->shift_name : ''),
            'sub' => ($log->jobCard?->job_card_number ?? '—') . ' · Log #' . $log->id,
            'fields' => [
                ['label' => 'OK Qty', 'value' => rtrim(rtrim((string) $log->ok_qty, '0'), '.')],
                ['label' => 'Rejected', 'value' => rtrim(rtrim((string) $log->rejected_qty, '0'), '.')],
            ],
            'performedBy' => $isOutsourced
                ? ['type' => 'outsource', 'name' => $log->processorParty?->party_name ?? '—', 'role' => 'Vendor']
                : ['type' => 'inhouse', 'name' => $log->processorEmployee?->employee_name ?? $log->operator?->employee_name ?? '—', 'role' => 'Operator'],
            'docNo' => 'PL-' . str_pad((string) $log->id, 4, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.process-log', $log->id),
        ]);
    }

    public function rejection(Rejection $rejection)
    {
        $rejection->load(['jobCard.item', 'process']);

        return $this->render([
            'kindLabel' => 'Rejected',
            'stripeColor' => '#9c5a2e',
            'title' => $rejection->jobCard?->item?->item_name ?? '—',
            'sub' => ($rejection->jobCard?->job_card_number ?? '—') . ' · ' . ($rejection->process?->process_name ?? '—'),
            'fields' => [
                ['label' => 'Rejected Qty', 'value' => rtrim(rtrim((string) $rejection->rejected_qty, '0'), '.')],
                ['label' => 'Reason', 'value' => $rejection->reason_code ?: '—'],
            ],
            'status' => [
                'label' => $rejection->review_status === Rejection::STATUS_REVIEWED ? 'Reviewed' : 'Hold',
                'tone' => $rejection->review_status === Rejection::STATUS_REVIEWED ? 'ok' : 'warn',
            ],
            'docNo' => 'REJ-' . str_pad((string) $rejection->id, 4, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.rejection', $rejection->id),
        ]);
    }

    public function materialIssue(MaterialIssue $issue)
    {
        $issue->load(['requirement.component', 'requirement.jobCard', 'storeLocation']);

        return $this->render([
            'kindLabel' => 'Issued',
            'stripeColor' => '#2f6b4f',
            'title' => $issue->requirement?->component?->item_name ?? '—',
            'sub' => ($issue->requirement?->jobCard?->job_card_number ?? '—') . ' · Component',
            'fields' => [
                ['label' => 'Batch No.', 'value' => $issue->batch_no ?: '—'],
                ['label' => 'Qty', 'value' => rtrim(rtrim((string) $issue->issued_qty, '0'), '.')],
                ['label' => 'Issued', 'value' => $issue->issue_date?->format('d M y') ?? '—'],
                ['label' => 'Store', 'value' => $issue->storeLocation?->name ?? '—'],
            ],
            'performedBy' => [
                'type' => 'inhouse',
                'name' => $issue->issuedByEmployee?->employee_name ?? $issue->issuedByEmployee?->name ?? '—',
                'role' => 'Store Keeper',
            ],
            'docNo' => 'MI-' . str_pad((string) $issue->id, 4, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.material-issue', $issue->id),
        ]);
    }

    public function outsourceChallanItem(JobCardChallanItem $item)
    {
        $item->load(['challan.destinationParty', 'jobCard.item', 'process']);

        return $this->render([
            'kindLabel' => 'Outsourced',
            'stripeColor' => '#9c5a2e',
            'title' => $item->jobCard?->item?->item_name ?? '—',
            'sub' => ($item->challan?->challan_number ?? '—') . ' · ' . ($item->process?->process_name ?? '—'),
            'fields' => [
                ['label' => 'Qty', 'value' => rtrim(rtrim((string) $item->dispatched_qty, '0'), '.')],
                ['label' => 'Dispatched', 'value' => $item->challan?->challan_date?->format('d M y') ?? '—'],
            ],
            'performedBy' => [
                'type' => 'outsource',
                'name' => $item->challan?->destinationParty?->party_name ?? '—',
                'role' => 'Vendor',
            ],
            'docNo' => ($item->challan?->challan_number ?? 'OC') . '-' . str_pad((string) $item->id, 2, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.outsource-item', $item->id),
        ]);
    }

    public function finishedGoodsStock(ProductionReceipt $receipt)
    {
        $receipt->load(['item', 'storeLocation', 'jobCard']);

        return $this->render([
            'kindLabel' => 'FG Stock',
            'stripeColor' => '#5a5590',
            'title' => $receipt->item?->item_name ?? '—',
            'sub' => $receipt->storeLocation?->name ?? '—',
            'fields' => [
                ['label' => 'Batch', 'value' => $receipt->jobCard?->job_card_number ?? '—'],
                ['label' => 'Qty', 'value' => rtrim(rtrim((string) $receipt->received_qty, '0'), '.')],
                ['label' => 'Received', 'value' => $receipt->received_at?->format('d M y') ?? '—'],
                ['label' => 'Location', 'value' => $receipt->storeLocation?->code ?? '—'],
            ],
            'docNo' => 'FG-' . str_pad((string) $receipt->id, 5, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.fg-stock', $receipt->id),
        ]);
    }

    public function inspectionResult(InspectionReport $report)
    {
        $report->load(['item', 'process']);
        $passed = (float) $report->rejected_qty <= 0;

        return $this->render([
            'kindLabel' => InspectionReport::CONTROL_METHOD_BY_TYPE[$report->report_type] ?? 'Inspection',
            'stripeColor' => '#1f3a5f',
            'title' => $report->item?->item_name ?? '—',
            'sub' => $report->report_number . ' · ' . ($report->process?->process_name ?? '—'),
            'fields' => [
                ['label' => 'Sampled', 'value' => (string) ($report->sampling_qty ?? '—')],
                ['label' => 'OK / Rej.', 'value' => rtrim(rtrim((string) $report->ok_qty, '0'), '.') . ' / ' . rtrim(rtrim((string) $report->rejected_qty, '0'), '.')],
            ],
            'status' => [
                'label' => $passed ? 'Passed' : 'Failed',
                'tone' => $passed ? 'ok' : 'warn',
            ],
            'docNo' => $report->report_number,
            'qrValue' => route('pdf.tags.inspection-result', $report->id),
        ]);
    }

    public function locationBin(Location $location)
    {
        $location->load('parent');

        return $this->render([
            'kindLabel' => 'Bin',
            'stripeColor' => '#5a5590',
            'title' => $location->name,
            'sub' => $location->parent?->name ?? 'Top-level store',
            'fields' => [
                ['label' => 'Code', 'value' => $location->code],
                ['label' => 'Active', 'value' => $location->is_active ? 'Yes' : 'No'],
            ],
            'docNo' => 'LOC-' . str_pad((string) $location->id, 4, '0', STR_PAD_LEFT),
            'qrValue' => route('pdf.tags.location-bin', $location->id),
        ]);
    }

    protected function jobCardStatusLabel(int $status): string
    {
        return match ($status) {
            JobCard::STATUS_DRAFT => 'Draft',
            JobCard::STATUS_IN_PROGRESS => 'In Progress',
            JobCard::STATUS_ON_HOLD => 'On Hold',
            JobCard::STATUS_COMPLETED => 'Completed',
            JobCard::STATUS_CLOSED => 'Closed',
            default => '—',
        };
    }

    protected function render(array $data)
    {
        $data['qrDataUri'] = $this->qrCodeService->dataUri($data['qrValue']);
        $data['performedBy'] = $data['performedBy'] ?? null;
        $data['status'] = $data['status'] ?? null;

        return Pdf::loadView('pdf.tags.tag', $data)
            ->setPaper([0, 0, 255.12, 158.74]); // 90mm x 56mm in points
    }
}

<?php

namespace App\Services;

use App\Models\JobCard;
use Barryvdh\DomPDF\Facade\Pdf;

class JobCardRoutePrintService
{
    public function __construct(protected JobCardMovementService $movementService)
    {
    }

    public function render(int $jobCardId)
    {
        $jobCard = JobCard::with(['item', 'party', 'outputLocation', 'currentProcess'])->findOrFail($jobCardId);
        $summary = $this->movementService->getProcessSummary($jobCardId);

        // Every route step always has a rework row (even all-zero, since no
        // rework ever happened there) — only print rework rows/section when
        // something actually moved through that bucket, so a job card with
        // no rework history doesn't get a page of empty zeros.
        $summary['rework'] = array_values(array_filter(
            $summary['rework'],
            fn (array $row) => $row['in'] > 0 || $row['unaccepted'] > 0 || $row['ok'] > 0
                || $row['rejected'] > 0 || $row['pending'] > 0 || $row['to_move'] > 0
        ));

        return Pdf::loadView('pdf.job-card-route', [
            'jobCard' => $jobCard,
            'summary' => $summary,
            'statusLabel' => $this->statusLabel((int) $jobCard->status),
        ]);
    }

    protected function statusLabel(int $status): string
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
}

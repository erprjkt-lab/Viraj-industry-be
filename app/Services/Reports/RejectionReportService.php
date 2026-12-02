<?php

namespace App\Services\Reports;

use App\Models\Rejection;
use App\Models\RejectionReason;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RejectionReportService
{
    private const REVIEW_LABELS = [
        Rejection::STATUS_PENDING => 'Pending',
        Rejection::STATUS_REVIEWED => 'Reviewed',
    ];

    /**
     * Every real rejection row, with its reason looked up from rejection_reasons by code
     * (reason_code is a plain field, not a DB foreign key, but the values are real either way).
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Rejection::query()
            ->with(['jobCard:id,job_card_number', 'process:id,process_name']);

        if (! empty($filters['job_card_id'])) {
            $query->where('job_card_id', (int) $filters['job_card_id']);
        }

        if (isset($filters['review_status']) && $filters['review_status'] !== '') {
            $query->where('review_status', (int) $filters['review_status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('created_at')->paginate($perPage);

        $reasonCodes = $page->getCollection()->pluck('reason_code')->filter()->unique()->values();
        $reasons = RejectionReason::whereIn('code', $reasonCodes)->get()->keyBy('code');

        $page->getCollection()->transform(function (Rejection $r) use ($reasons) {
            $reason = $r->reason_code ? $reasons->get($r->reason_code) : null;

            return [
                'id' => $r->id,
                'job_card_number' => $r->jobCard?->job_card_number,
                'process' => $r->process?->process_name,
                'reason_code' => $r->reason_code,
                'reason' => $reason?->reason,
                'rejected_qty' => (float) $r->rejected_qty,
                'review_status' => $r->review_status,
                'review_status_label' => self::REVIEW_LABELS[$r->review_status] ?? 'Unknown',
                'created_at' => $r->created_at?->toDateTimeString(),
            ];
        });

        return $page;
    }
}

<?php

namespace App\Services\Reports;

use App\Models\JobCardChallanRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class OutsourceChallanReportService
{
    private const STATUS_LABELS = [
        JobCardChallanRequest::STATUS_PENDING => 'Pending',
        JobCardChallanRequest::STATUS_FULFILLED => 'Fulfilled',
    ];

    /**
     * Real requested/dispatched/consumed quantities per outsource request, with aging
     * for anything still pending.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = JobCardChallanRequest::query()
            ->with(['jobCard:id,job_card_number', 'process:id,process_name', 'requestedByEmployee:id,employee_name']);

        if (! empty($filters['job_card_id'])) {
            $query->where('job_card_id', (int) $filters['job_card_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('requested_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('requested_at', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('requested_at')->paginate($perPage);

        $page->getCollection()->transform(function (JobCardChallanRequest $r) {
            $isPending = $r->status === JobCardChallanRequest::STATUS_PENDING;

            return [
                'id' => $r->id,
                'job_card_number' => $r->jobCard?->job_card_number,
                'process' => $r->process?->process_name,
                'requested_qty' => (float) $r->requested_qty,
                'dispatched_qty' => (float) $r->dispatched_qty,
                'consumed_qty' => (float) $r->consumed_qty,
                'status' => $r->status,
                'status_label' => self::STATUS_LABELS[$r->status] ?? 'Unknown',
                'requested_by' => $r->requestedByEmployee?->employee_name,
                'requested_at' => $r->requested_at?->toDateTimeString(),
                'days_pending' => $isPending && $r->requested_at
                    ? (int) Carbon::parse($r->requested_at)->diffInDays(now())
                    : null,
            ];
        });

        return $page;
    }
}

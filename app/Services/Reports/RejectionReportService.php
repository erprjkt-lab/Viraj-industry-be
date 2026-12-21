<?php

namespace App\Services\Reports;

use App\Models\Rejection;
use App\Models\RejectionReason;
use App\Models\RejectionReview;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RejectionReportService
{
    private const REVIEW_LABELS = [
        Rejection::STATUS_PENDING => 'Pending',
        Rejection::STATUS_REVIEWED => 'Reviewed',
    ];

    /**
     * Every real rejection row. Its reason is the one picked on its reviews
     * (rejection_reviews.reason_id), plus rejections.reason_code if one was stored.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Rejection::query()
            ->with([
                'jobCard:id,job_card_number,item_id',
                'jobCard.item:id,item_name',
                'process:id,process_name',
                // The reason is picked when the rejection is reviewed, one per review.
                'reviews:id,rejection_id,reason_id',
                'reviews.reason:id,code,reason',
            ])
            // How the raised qty was settled. Only APPROVED reviews count: that's
            // when a reject is written off and a rework is moved back on the route.
            ->withSum(['reviews as scrap_qty' => fn ($q) => $q
                ->where('status', RejectionReview::STATUS_APPROVED)
                ->where('decision', RejectionReview::DECISION_REJECT)], 'reviewed_qty')
            ->withSum(['reviews as rework_qty' => fn ($q) => $q
                ->where('status', RejectionReview::STATUS_APPROVED)
                ->where('decision', RejectionReview::DECISION_REWORK)], 'reviewed_qty');

        if (! empty($filters['job_card_id'])) {
            $query->where('job_card_id', (int) $filters['job_card_id']);
        }

        // A rejection's item is its job card's item.
        if (! empty($filters['item_id'])) {
            $query->whereHas('jobCard', fn ($q) => $q->where('item_id', (int) $filters['item_id']));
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
            // Reasons come from the rejection's reviews; a split review (part
            // reject, part rework) can give more than one, listed in order.
            // A reason_code stored on the rejection itself, if any, comes first.
            $reviewReasons = $r->reviews->sortBy('id')->pluck('reason')->filter();
            $stored = $r->reason_code ? $reasons->get($r->reason_code) : null;
            $all = collect([$stored])->filter()->concat($reviewReasons)->unique('id')->values();
            $codes = $all->pluck('code')->filter()->unique();
            $texts = $all->pluck('reason')->filter()->unique();

            return [
                'id' => $r->id,
                'job_card_number' => $r->jobCard?->job_card_number,
                'item_name' => $r->jobCard?->item?->item_name,
                'process' => $r->process?->process_name,
                'reason_code' => $codes->isNotEmpty() ? $codes->implode(', ') : $r->reason_code,
                'reason' => $texts->isNotEmpty() ? $texts->implode(', ') : null,
                // Everything raised at the process, before review.
                'rejected_qty' => (float) $r->rejected_qty,
                'scrap_qty' => round((float) $r->scrap_qty, 3),
                'rework_qty' => round((float) $r->rework_qty, 3),
                // Not yet settled by an approved review (includes reviews still awaiting approval).
                'pending_review_qty' => round(max((float) $r->rejected_qty - (float) $r->scrap_qty - (float) $r->rework_qty, 0), 3),
                'review_status' => $r->review_status,
                'review_status_label' => self::REVIEW_LABELS[$r->review_status] ?? 'Unknown',
                'created_at' => $r->created_at?->toDateTimeString(),
            ];
        });

        return $page;
    }
}

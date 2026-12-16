<?php

namespace App\Repositories;

use App\Models\Rejection;
use App\Models\RejectionReview;

class RejectionRepository
{
    protected $model;

    public function __construct(Rejection $model)
    {
        $this->model = $model;
    }

    public function create(array $data): Rejection
    {
        return $this->model->create($data);
    }

    public function findById(int $id): Rejection
    {
        return $this->model->with(['process', 'reviews'])->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(['process', 'reviews.reason', 'reviews.machine', 'reviews.vendor',
            'reviews.reworkProcess', 'reviews.challanItem.challan'])
            ->where('job_card_id', $jobCardId)
            ->latest('created_at')
            ->get();
    }

    public function findPending(array $filters = [], int $perPage = 15)
    {
        $query = $this->model->with(['process', 'jobCard.item', 'jobCard.party', 'reviews'])
            ->where('review_status', Rejection::STATUS_PENDING);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('jobCard', fn ($jc) => $jc->where('job_card_number', 'like', "%{$search}%")
                    ->orWhereHas('item', fn ($i) => $i->where('item_name', 'like', "%{$search}%")
                        ->orWhere('item_code', 'like', "%{$search}%")))
                    ->orWhereHas('process', fn ($p) => $p->where('process_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest('created_at')->paginate($perPage);
    }

    // Pending rejections grouped by job card (one row per job card instead of
    // per rejection), so a job card's rejections can't be split across pages
    // with mismatched totals. Groups are paginated in-memory since the page
    // boundary is on distinct job_card_id, not on the rejections table itself.
    public function findPendingGroupedByJobCard(array $filters, int $perPage = 15, int $page = 1): array
    {
        $buildQuery = function () use ($filters) {
            $query = $this->model->query()->where('review_status', Rejection::STATUS_PENDING);

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->whereHas('jobCard', fn ($jc) => $jc->where('job_card_number', 'like', "%{$search}%")
                        ->orWhereHas('item', fn ($i) => $i->where('item_name', 'like', "%{$search}%")
                            ->orWhere('item_code', 'like', "%{$search}%")))
                        ->orWhereHas('process', fn ($p) => $p->where('process_name', 'like', "%{$search}%"));
                });
            }

            return $query;
        };

        $groups = $buildQuery()
            ->select('job_card_id')
            ->selectRaw('MAX(created_at) as latest_at')
            ->groupBy('job_card_id')
            ->orderByDesc('latest_at')
            ->get();

        $total = $groups->count();
        $pageIds = $groups->forPage($page, $perPage)->pluck('job_card_id')->values();

        if ($pageIds->isEmpty()) {
            return ['job_card_ids' => [], 'rejections_by_job_card' => collect(), 'total' => $total];
        }

        $rejections = $buildQuery()
            ->whereIn('job_card_id', $pageIds)
            ->with(['jobCard.item', 'jobCard.party', 'process', 'reviews'])
            ->latest('created_at')
            ->get()
            ->groupBy('job_card_id');

        return ['job_card_ids' => $pageIds->all(), 'rejections_by_job_card' => $rejections, 'total' => $total];
    }

    public function sumReviewedQty(int $rejectionId): float
    {
        return (float) $this->model->findOrFail($rejectionId)
            ->reviews()
            ->sum('reviewed_qty');
    }

    public function sumApprovedReviewedQty(int $rejectionId): float
    {
        return (float) $this->model->findOrFail($rejectionId)
            ->reviews()
            ->where('status', RejectionReview::STATUS_APPROVED)
            ->sum('reviewed_qty');
    }

    // Qty permanently written off (approved Reject decision) across every
    // rejection on a job card — this is the only rejection-side qty that
    // counts as "settled" toward completion. Rework qty is excluded: it
    // re-enters production and only counts once it comes back as a receipt.
    public function sumFinalRejectedQtyForJobCard(int $jobCardId): float
    {
        return (float) RejectionReview::query()
            ->join('rejections', 'rejections.id', '=', 'rejection_reviews.rejection_id')
            ->where('rejections.job_card_id', $jobCardId)
            ->where('rejection_reviews.decision', RejectionReview::DECISION_REJECT)
            ->where('rejection_reviews.status', RejectionReview::STATUS_APPROVED)
            ->sum('rejection_reviews.reviewed_qty');
    }

    public function update(int $id, array $data): Rejection
    {
        $rejection = $this->findById($id);
        $rejection->update($data);

        return $rejection;
    }

    public function findByProcessLog(int $processLogId): ?Rejection
    {
        return $this->model->where('process_log_id', $processLogId)->first();
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

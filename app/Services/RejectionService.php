<?php

namespace App\Services;

use App\Repositories\RejectionRepository;

class RejectionService
{
    public function __construct(protected RejectionRepository $repo)
    {
    }

    public function getRejectionsForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    public function getPendingRejections(array $filters = [], int $perPage = 15)
    {
        return $this->repo->findPending($filters, $perPage);
    }

    public function getPendingGroupedByJobCard(array $filters = [], int $perPage = 15, int $page = 1): array
    {
        $result = $this->repo->findPendingGroupedByJobCard($filters, $perPage, $page);

        $items = collect($result['job_card_ids'])->map(function ($jobCardId) use ($result) {
            $group = $result['rejections_by_job_card']->get($jobCardId, collect());
            $jobCard = $group->first()?->jobCard;

            $totalRejected = $group->sum(fn ($r) => (float) $r->rejected_qty);
            $totalPending = $group->sum(fn ($r) => max(0, (float) $r->rejected_qty - $r->reviews->sum('reviewed_qty')));

            return [
                'job_card_id' => $jobCardId,
                'job_card_number' => $jobCard?->job_card_number,
                'job_card_date' => $jobCard?->job_card_date?->toDateString(),
                'ordered_qty' => $jobCard?->ordered_qty,
                'item_name' => $jobCard?->item?->item_name,
                'party_name' => $jobCard?->party?->party_name,
                'process_names' => $group->pluck('process.process_name')->filter()->unique()->values()->all(),
                'rejection_count' => $group->count(),
                'total_rejected_qty' => round($totalRejected, 3),
                'total_pending_qty' => round($totalPending, 3),
                'rejections' => $group->map(fn ($r) => [
                    'id' => $r->id,
                    'process_id' => $r->process_id,
                    'process_name' => $r->process?->process_name,
                    'rejected_qty' => $r->rejected_qty,
                    'pending_qty' => number_format(max(0, (float) $r->rejected_qty - $r->reviews->sum('reviewed_qty')), 3, '.', ''),
                    'reason_code' => $r->reason_code,
                    'review_status' => $r->review_status,
                ])->values()->all(),
            ];
        })->values()->all();

        return ['items' => $items, 'total' => $result['total']];
    }
}

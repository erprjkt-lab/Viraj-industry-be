<?php

namespace App\Repositories;

use App\Models\JobCardChallanRequest;

class JobCardChallanRequestRepository
{
    protected $model;

    const EAGER_LOADS = ['jobCard.item', 'process', 'requestedByEmployee'];

    public function __construct(JobCardChallanRequest $model)
    {
        $this->model = $model;
    }

    public function create(array $data): JobCardChallanRequest
    {
        $request = $this->model->create($data);

        return $request->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): JobCardChallanRequest
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function lockById(int $id): JobCardChallanRequest
    {
        return $this->model->lockForUpdate()->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->get();
    }

    public function findPending(array $filters = [], int $perPage = 15)
    {
        $query = $this->model->with(self::EAGER_LOADS)
            ->where('status', JobCardChallanRequest::STATUS_PENDING);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('jobCard', fn ($jc) => $jc->where('job_card_number', 'like', "%{$search}%")
                    ->orWhereHas('item', fn ($i) => $i->where('item_name', 'like', "%{$search}%")
                        ->orWhere('item_code', 'like', "%{$search}%")))
                    ->orWhereHas('process', fn ($p) => $p->where('process_name', 'like', "%{$search}%"));
            });
        }

        return $query->oldest('requested_at')->paginate($perPage);
    }

    public function findPendingForJobCardProcess(int $jobCardId, int $processId, bool $isRework)
    {
        return $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->where('is_rework', $isRework)
            ->where('status', JobCardChallanRequest::STATUS_PENDING)
            ->oldest('requested_at')
            ->lockForUpdate()
            ->get();
    }

    public function incrementDispatched(int $id, float $qty): void
    {
        $this->model->whereKey($id)->increment('dispatched_qty', $qty);
    }

    public function decrementDispatched(int $id, float $qty): void
    {
        $this->model->whereKey($id)->decrement('dispatched_qty', $qty);
    }

    public function incrementConsumed(int $id, float $qty): void
    {
        $this->model->whereKey($id)->increment('consumed_qty', $qty);
    }

    public function decrementConsumed(int $id, float $qty): void
    {
        $this->model->whereKey($id)->decrement('consumed_qty', $qty);
    }

    public function markFulfilled(int $id): void
    {
        $this->model->whereKey($id)->update(['status' => JobCardChallanRequest::STATUS_FULFILLED]);
    }

    public function markPending(int $id): void
    {
        $this->model->whereKey($id)->update(['status' => JobCardChallanRequest::STATUS_PENDING]);
    }

    public function existsForJobCardProcess(int $jobCardId, int $processId): bool
    {
        return $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->exists();
    }

    public function findConsumedForJobCardProcess(int $jobCardId, int $processId, bool $isRework)
    {
        return $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->where('is_rework', $isRework)
            ->where('consumed_qty', '>', 0)
            ->latest()
            ->lockForUpdate()
            ->get();
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    // requested_qty - consumed_qty = everything not yet resolved in-house, i.e.
    // still pending or dispatched-and-not-yet-received back. Callers subtract
    // received_qty (from job_card_challan_items) separately to net out the
    // portion that's already back and already reflected in process_logs.
    public function sumUnconsumedForProcess(int $jobCardId, int $processId, bool $isRework): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->where('is_rework', $isRework)
            ->selectRaw('COALESCE(SUM(requested_qty - consumed_qty), 0) as total')
            ->value('total');
    }
}

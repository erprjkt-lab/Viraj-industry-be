<?php

namespace App\Repositories;

use App\Models\JobCardChallanItem;

class JobCardChallanItemRepository
{
    protected $model;

    const EAGER_LOADS = ['jobCard', 'process', 'challanRequest', 'challan'];

    public function __construct(JobCardChallanItem $model)
    {
        $this->model = $model;
    }

    public function create(array $data): JobCardChallanItem
    {
        $item = $this->model->create($data);

        return $item->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): JobCardChallanItem
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByChallan(int $challanId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('challan_id', $challanId)
            ->latest()
            ->get();
    }

    public function incrementReceived(int $id, float $qty): void
    {
        $this->model->whereKey($id)->increment('received_qty', $qty);
    }

    public function decrementReceived(int $id, float $qty): void
    {
        $this->model->whereKey($id)->decrement('received_qty', $qty);
    }

    public function incrementRejected(int $id, float $qty): void
    {
        $this->model->whereKey($id)->increment('rejected_qty', $qty);
    }

    public function decrementRejected(int $id, float $qty): void
    {
        $this->model->whereKey($id)->decrement('rejected_qty', $qty);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    // A challan item is fully accounted for once ok + rejected qty received
    // back from the vendor covers what was dispatched — a rejected unit is
    // still "back", it just didn't come back good.
    public function allReceivedForChallan(int $challanId): bool
    {
        return ! $this->model
            ->where('challan_id', $challanId)
            ->whereRaw('(received_qty + rejected_qty) < dispatched_qty')
            ->exists();
    }

    public function sumReceivedForProcess(int $jobCardId, int $processId, bool $isRework): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->where('is_rework', $isRework)
            ->selectRaw('COALESCE(SUM(received_qty + rejected_qty), 0) as total')
            ->value('total');
    }
}

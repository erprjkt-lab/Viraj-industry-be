<?php

namespace App\Repositories;

use App\Models\JobCardChallan;
use App\Services\DocumentSequenceService;

class JobCardChallanRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['destinationParty', 'items.jobCard.item', 'items.process', 'items.challanRequest'];

    public function __construct(JobCardChallan $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): JobCardChallan
    {
        $data['challan_number'] = $this->nextChallanNumber();
        $challan = $this->model->create($data);

        return $challan->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): JobCardChallan
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->whereHas('items', fn ($q) => $q->where('job_card_id', $jobCardId))
            ->latest()
            ->get();
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['destination_party_id'])) {
            $query->where('destination_party_id', $filters['destination_party_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('challan_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('challan_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('challan_number', 'like', "%{$search}%")
                    ->orWhereHas('destinationParty', fn ($p) => $p->where('party_name', 'like', "%{$search}%"))
                    ->orWhereHas('items.jobCard', fn ($jc) => $jc->where('job_card_number', 'like', "%{$search}%"))
                    ->orWhereHas('items.process', fn ($p) => $p->where('process_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    // Tile counts for the Outsource list (Open/Received/Closed), honoring the
    // same party/date filters as the list but never the status filter itself
    // — each tile needs the count for its own status regardless of which
    // status tab is currently selected.
    public function countsByStatus(array $filters): array
    {
        $query = $this->model->query();

        if (! empty($filters['destination_party_id'])) {
            $query->where('destination_party_id', $filters['destination_party_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('challan_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('challan_date', '<=', $filters['to_date']);
        }

        $counts = (clone $query)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'open' => (int) ($counts[JobCardChallan::STATUS_OPEN] ?? 0),
            'received' => (int) ($counts[JobCardChallan::STATUS_RECEIVED] ?? 0),
            'closed' => (int) ($counts[JobCardChallan::STATUS_CLOSED] ?? 0),
            'all' => (int) $counts->sum(),
        ];
    }

    public function update(int $id, array $data): JobCardChallan
    {
        $challan = $this->findById($id);
        $challan->update($data);

        return $challan->fresh(self::EAGER_LOADS);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    protected function nextChallanNumber(): string
    {
        return $this->sequences->next('job_card_challan', 'JCC-', 4);
    }
}

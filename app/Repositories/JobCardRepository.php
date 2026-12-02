<?php

namespace App\Repositories;

use App\Models\JobCard;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class JobCardRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['item', 'party', 'outputLocation', 'currentProcess', 'routes.process'];

    public function __construct(JobCard $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $routeSteps)
    {
        return DB::transaction(function () use ($headerData, $routeSteps) {
            $headerData['job_card_number'] = $this->nextJobCardNumber();
            $jobCard = $this->model->create($headerData);
            $jobCard->routes()->createMany($routeSteps);

            return $jobCard->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        // Include routes/currentProcess here too (not just findById()) — the
        // IPR/FIR/IIR quality pages list job cards from this endpoint and build
        // their process picker straight from each row's `routes`, so a job card
        // missing that relation breaks clicking into it.
        $query = $this->model->query()->with(['item', 'party', 'outputLocation', 'currentProcess', 'routes.process']);

        if (isset($filters['status']) && $filters['status'] !== '') {
            $statuses = is_array($filters['status']) ? $filters['status'] : explode(',', (string) $filters['status']);
            $query->whereIn('status', $statuses);
        }

        if (! empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', $filters['party_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('job_card_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('job_card_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('job_card_number', 'like', "%{$search}%")
                    ->orWhereHas('item', fn ($i) => $i->where('item_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $data)
    {
        $jobCard = $this->findById($id);
        $jobCard->update($data);

        return $jobCard->fresh(self::EAGER_LOADS);
    }

    public function delete(int $id)
    {
        $jobCard = $this->findById($id);

        return $jobCard->delete();
    }

    protected function nextJobCardNumber(): string
    {
        return $this->sequences->next('job_card', 'JC-', 4);
    }
}

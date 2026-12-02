<?php

namespace App\Repositories;

use App\Models\CustomerComplaint;
use App\Services\DocumentSequenceService;

class CustomerComplaintRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['party', 'salesInvoice', 'item', 'returnLocation', 'resolutions'];

    public function __construct(CustomerComplaint $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): CustomerComplaint
    {
        $complaint = $this->model->create($data);

        return $complaint->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): CustomerComplaint
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', $filters['party_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('complaint_number', 'like', "%{$search}%")
                    ->orWhereHas('party', fn ($p) => $p->where('party_name', 'like', "%{$search}%"))
                    ->orWhereHas('item', fn ($i) => $i->where('item_name', 'like', "%{$search}%")
                        ->orWhere('item_code', 'like', "%{$search}%"));
            });
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function update(int $id, array $data): CustomerComplaint
    {
        $complaint = $this->findById($id);
        $complaint->update($data);

        return $complaint->fresh(self::EAGER_LOADS);
    }

    public function nextComplaintNumber(): string
    {
        $year = date('y');

        return 'CC/' . $year . '/' . $this->sequences->next("customer_complaint_{$year}", '', 3);
    }
}

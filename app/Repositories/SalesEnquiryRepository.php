<?php

namespace App\Repositories;

use App\Models\SalesEnquiry;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class SalesEnquiryRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['party', 'items.item', 'items.uom'];

    public function __construct(SalesEnquiry $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $salesEnquiry = $this->model->create($headerData);

            $salesEnquiry->items()->createMany($items);

            return $salesEnquiry->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', $filters['party_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('enquiry_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('enquiry_date', '<=', $filters['to_date']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $salesEnquiry = $this->findById($id);
            $salesEnquiry->update($headerData);

            if ($items !== null) {
                $salesEnquiry->items()->delete();
                $salesEnquiry->items()->createMany($items);
            }

            return $salesEnquiry->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $salesEnquiry = $this->findById($id);

        return $salesEnquiry->delete();
    }

    public function nextEnquiryNumber(): string
    {
        return $this->sequences->next('sales_enquiry', 'SE-', 4);
    }
}

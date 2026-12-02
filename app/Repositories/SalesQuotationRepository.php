<?php

namespace App\Repositories;

use App\Models\SalesQuotation;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class SalesQuotationRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['party', 'salesEnquiry', 'previousQuotation', 'items.item', 'items.uom'];

    public function __construct(SalesQuotation $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $salesQuotation = $this->model->create($headerData);

            $salesQuotation->items()->createMany($items);

            return $salesQuotation->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByEnquiry(int $salesEnquiryId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('sales_enquiry_id', $salesEnquiryId)
            ->latest()
            ->get();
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

        if (! empty($filters['sales_enquiry_id'])) {
            $query->where('sales_enquiry_id', $filters['sales_enquiry_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('quotation_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('quotation_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                    ->orWhereHas('party', fn ($p) => $p->where('party_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $salesQuotation = $this->findById($id);
            $salesQuotation->update($headerData);

            if ($items !== null) {
                $salesQuotation->items()->delete();
                $salesQuotation->items()->createMany($items);
            }

            return $salesQuotation->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $salesQuotation = $this->findById($id);

        return $salesQuotation->delete();
    }

    public function nextQuotationNumber(): string
    {
        return $this->sequences->next('sales_quotation', 'CQ-', 4);
    }
}

<?php

namespace App\Repositories;

use App\Models\SalesOrder;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class SalesOrderRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['party', 'salesQuotation', 'items.item', 'items.uom'];

    public function __construct(SalesOrder $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $salesOrder = $this->model->create($headerData);

            $salesOrder->items()->createMany($items);

            return $salesOrder->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByQuotation(int $salesQuotationId)
    {
        return $this->model->where('sales_quotation_id', $salesQuotationId)->first();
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
            $query->whereDate('order_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('order_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('party', fn ($p) => $p->where('party_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $salesOrder = $this->findById($id);
            $salesOrder->update($headerData);

            if ($items !== null) {
                $salesOrder->items()->delete();
                $salesOrder->items()->createMany($items);
            }

            return $salesOrder->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $salesOrder = $this->findById($id);

        return $salesOrder->delete();
    }

    public function nextOrderNumber(): string
    {
        return $this->sequences->next('sales_order', 'SO-', 4);
    }
}

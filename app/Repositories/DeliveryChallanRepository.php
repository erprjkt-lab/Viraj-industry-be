<?php

namespace App\Repositories;

use App\Models\DeliveryChallan;
use App\Services\DocumentSequenceService;

class DeliveryChallanRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['party', 'items.item', 'items.uom', 'items.salesOrderItem.salesOrder', 'items.stocks.location'];

    public function __construct(DeliveryChallan $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): DeliveryChallan
    {
        $data['challan_number'] = $this->nextChallanNumber();
        $challan = $this->model->create($data);

        return $challan->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): DeliveryChallan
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

        if (! empty($filters['sales_order_id'])) {
            $query->whereHas('items.salesOrderItem', function ($q) use ($filters) {
                $q->where('sales_order_id', $filters['sales_order_id']);
            });
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('challan_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('challan_date', '<=', $filters['to_date']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findByOrder(int $salesOrderId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->whereHas('items.salesOrderItem', function ($q) use ($salesOrderId) {
                $q->where('sales_order_id', $salesOrderId);
            })
            ->latest()
            ->get();
    }

    public function update(int $id, array $data): DeliveryChallan
    {
        $challan = $this->findById($id);
        $challan->update($data);

        return $challan->fresh(self::EAGER_LOADS);
    }

    protected function nextChallanNumber(): string
    {
        return $this->sequences->next('delivery_challan', 'DC-', 4);
    }
}

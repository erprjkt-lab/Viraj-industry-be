<?php

namespace App\Repositories;

use App\Models\StockTransfer;
use App\Services\DocumentSequenceService;

class StockTransferRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'fromLocation', 'toLocation'];

    public function __construct(StockTransfer $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData): StockTransfer
    {
        $stockTransfer = $this->model->create($headerData);

        return $stockTransfer->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): StockTransfer
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['from_date'])) {
            $query->whereDate('transfer_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('transfer_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['item_id'])) {
            $query->whereHas('items', fn ($q) => $q->where('item_id', $filters['item_id']));
        }

        if (! empty($filters['from_location_id'])) {
            $query->where('from_location_id', $filters['from_location_id']);
        }

        if (! empty($filters['to_location_id'])) {
            $query->where('to_location_id', $filters['to_location_id']);
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function delete(int $id): void
    {
        $stockTransfer = $this->findById($id);
        $stockTransfer->items()->delete();
        $stockTransfer->delete();
    }

    public function nextTransferNumber(): string
    {
        return $this->sequences->next('stock_transfer', 'ST-', 4);
    }
}

<?php

namespace App\Repositories;

use App\Models\StockAdjustment;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class StockAdjustmentRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'location', 'approvedBy'];

    public function __construct(StockAdjustment $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $stockAdjustment = $this->model->create($headerData);

            $stockAdjustment->items()->createMany($items);

            return $stockAdjustment->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(['location']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('adjustment_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('adjustment_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('adjustment_number', 'like', "%{$search}%")
                    ->orWhereHas('items.item', fn ($i) => $i->where('item_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $stockAdjustment = $this->findById($id);
            $stockAdjustment->update($headerData);

            if ($items !== null) {
                $stockAdjustment->items()->delete();
                $stockAdjustment->items()->createMany($items);
            }

            return $stockAdjustment->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $stockAdjustment = $this->findById($id);

        return $stockAdjustment->delete();
    }

    public function nextAdjustmentNumber(): string
    {
        return $this->sequences->next('stock_adjustment', 'ADJ-', 4);
    }
}

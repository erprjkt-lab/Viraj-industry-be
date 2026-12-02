<?php

namespace App\Repositories;

use App\Models\StockRequisition;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class StockRequisitionRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'items.uom', 'department', 'requestedByEmployee', 'approvedBy'];

    public function __construct(StockRequisition $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $stockRequisition = $this->model->create($headerData);

            $items = array_map(function (array $item) {
                $item['pending_qty'] = $item['required_qty'];

                return $item;
            }, $items);

            $stockRequisition->items()->createMany($items);

            return $stockRequisition->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(['department', 'requestedByEmployee']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('requisition_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('requisition_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('requisition_number', 'like', "%{$search}%")
                    ->orWhereHas('items.item', fn ($i) => $i->where('item_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $stockRequisition = $this->findById($id);
            $stockRequisition->update($headerData);

            if ($items !== null) {
                $items = array_map(function (array $item) {
                    $item['pending_qty'] = $item['required_qty'];

                    return $item;
                }, $items);

                $stockRequisition->items()->delete();
                $stockRequisition->items()->createMany($items);
            }

            return $stockRequisition->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $stockRequisition = $this->findById($id);

        return $stockRequisition->delete();
    }

    public function nextRequisitionNumber(): string
    {
        return $this->sequences->next('stock_requisition', 'SRQ-', 4);
    }
}

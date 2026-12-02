<?php

namespace App\Repositories;

use App\Models\PurchaseOrder;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'items.uom', 'supplier', 'purchaseEnquiry'];

    public function __construct(PurchaseOrder $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $purchaseOrder = $this->model->create($headerData);
            $purchaseOrder->items()->createMany($items);

            return $purchaseOrder->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByEnquiry(int $purchaseEnquiryId)
    {
        return $this->model->where('purchase_enquiry_id', $purchaseEnquiryId)->first();
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('po_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('po_date', '<=', $filters['to_date']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $purchaseOrder = $this->findById($id);
            $purchaseOrder->update($headerData);

            if ($items !== null) {
                if ($purchaseOrder->items()->where('received_qty', '>', 0)->exists()) {
                    throw ValidationException::withMessages([
                        'items' => 'This purchase order has GRN receipts against it and its items can no longer be replaced.',
                    ]);
                }

                $purchaseOrder->items()->delete();
                $purchaseOrder->items()->createMany($items);
            }

            return $purchaseOrder->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $purchaseOrder = $this->findById($id);

        return $purchaseOrder->delete();
    }

    public function nextPoNumber(): string
    {
        return $this->sequences->next('purchase_order', 'PO-', 4);
    }
}

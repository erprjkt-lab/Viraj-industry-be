<?php

namespace App\Repositories;

use App\Models\PurchaseEnquiry;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class PurchaseEnquiryRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = [
        'items.item',
        'items.uom',
        'items.purchaseRequisitionItem.purchaseRequisition',
        'suppliers.supplier',
        'suppliers.quotation.items.item',
        'suppliers.quotation.items.uom',
        'purchaseOrders',
    ];

    public function __construct(PurchaseEnquiry $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items, array $suppliers)
    {
        return DB::transaction(function () use ($headerData, $items, $suppliers) {
            $purchaseEnquiry = $this->model->create($headerData);

            $purchaseEnquiry->items()->createMany($items);
            $purchaseEnquiry->suppliers()->createMany($suppliers);

            return $purchaseEnquiry->fresh(self::EAGER_LOADS);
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

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->whereHas('suppliers', function ($q) use ($filters) {
                $q->where('supplier_id', $filters['supplier_id']);
            });
        }

        if (! empty($filters['pr_number'])) {
            $query->whereHas('items.purchaseRequisitionItem.purchaseRequisition', function ($q) use ($filters) {
                $q->where('requisition_number', $filters['pr_number']);
            });
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('enquiry_number', 'like', "%{$search}%")
                    ->orWhereHas('suppliers.supplier', fn ($s) => $s->where('party_name', 'like', "%{$search}%"))
                    ->orWhereHas('items.item', fn ($i) => $i->where('item_name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('enquiry_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('enquiry_date', '<=', $filters['to_date']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $headerData, ?array $items = null, ?array $suppliers = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items, $suppliers) {
            $purchaseEnquiry = $this->findById($id);
            $purchaseEnquiry->update($headerData);

            if ($items !== null) {
                $purchaseEnquiry->items()->delete();
                $purchaseEnquiry->items()->createMany($items);
            }

            if ($suppliers !== null) {
                $purchaseEnquiry->suppliers()->delete();
                $purchaseEnquiry->suppliers()->createMany($suppliers);
            }

            return $purchaseEnquiry->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $purchaseEnquiry = $this->findById($id);

        return $purchaseEnquiry->delete();
    }

    public function nextEnquiryNumber(): string
    {
        return $this->sequences->next('purchase_enquiry', 'PE-', 4);
    }
}

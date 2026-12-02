<?php

namespace App\Repositories;

use App\Models\DeliveryChallanItem;

class DeliveryChallanItemRepository
{
    protected $model;

    const EAGER_LOADS = ['item', 'uom', 'stocks.location'];

    public function __construct(DeliveryChallanItem $model)
    {
        $this->model = $model;
    }

    public function create(array $data): DeliveryChallanItem
    {
        $item = $this->model->create($data);

        return $item->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): DeliveryChallanItem
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function lockById(int $id): DeliveryChallanItem
    {
        return $this->model->lockForUpdate()->findOrFail($id);
    }

    public function incrementBilled(int $id, float $qty): void
    {
        $this->model->whereKey($id)->increment('billed_qty', $qty);
    }

    public function decrementBilled(int $id, float $qty): void
    {
        $this->model->whereKey($id)->decrement('billed_qty', $qty);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'delivery_challan_items.id',
                'delivery_challan_items.delivery_challan_id',
                'delivery_challans.challan_number',
                'delivery_challans.challan_date',
                'delivery_challans.status as challan_status',
                'delivery_challans.party_id',
                'party_master.party_name',
                'delivery_challan_items.sales_order_item_id',
                'delivery_challan_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'delivery_challan_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'delivery_challan_items.dispatch_qty',
                'delivery_challan_items.rate',
                'delivery_challan_items.order_rate',
                'delivery_challan_items.discount_percent',
                'delivery_challan_items.discount_amount',
                'delivery_challan_items.tax_percent',
                'delivery_challan_items.tax_amount',
                'delivery_challan_items.line_total',
                'delivery_challan_items.billed_qty',
                'delivery_challan_items.item_remark',
            ])
            ->join('delivery_challans', 'delivery_challans.id', '=', 'delivery_challan_items.delivery_challan_id')
            ->whereNull('delivery_challans.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'delivery_challan_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('party_master', 'party_master.id', '=', 'delivery_challans.party_id')
            ->leftJoin('uoms', 'uoms.id', '=', 'delivery_challan_items.uom_id');

        if (! empty($filters['item_id'])) {
            $query->where('delivery_challan_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['delivery_challan_id'])) {
            $query->where('delivery_challan_items.delivery_challan_id', $filters['delivery_challan_id']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('delivery_challans.party_id', $filters['party_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('delivery_challans.status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('delivery_challans.challan_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('delivery_challans.challan_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('delivery_challans.challan_number', 'like', "%{$search}%")
                    ->orWhere('item_master.item_code', 'like', "%{$search}%")
                    ->orWhere('item_master.item_name', 'like', "%{$search}%")
                    ->orWhere('party_master.party_name', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['pending_billing'])) {
            $query->whereColumn('delivery_challan_items.dispatch_qty', '>', 'delivery_challan_items.billed_qty');
        }

        return $query->latest('delivery_challan_items.id')->paginate($perPage);
    }
}

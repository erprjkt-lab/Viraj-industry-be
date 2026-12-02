<?php

namespace App\Repositories;

use App\Models\SalesOrderItem;

class SalesOrderItemRepository
{
    protected $model;

    public function __construct(SalesOrderItem $model)
    {
        $this->model = $model;
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'sales_order_items.id',
                'sales_order_items.sales_order_id',
                'sales_orders.order_number',
                'sales_orders.order_date',
                'sales_orders.status as order_status',
                'sales_orders.party_id',
                'party.party_name',
                'sales_order_items.sales_quotation_item_id',
                'sales_order_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'sales_order_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'sales_order_items.qty',
                'sales_order_items.rate',
                'sales_order_items.quoted_rate',
                'sales_order_items.discount_percent',
                'sales_order_items.discount_amount',
                'sales_order_items.tax_percent',
                'sales_order_items.tax_amount',
                'sales_order_items.line_total',
                'sales_order_items.committed_date',
                'sales_order_items.item_remark',
            ])
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->whereNull('sales_orders.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'sales_order_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('party_master as party', 'party.id', '=', 'sales_orders.party_id')
            ->leftJoin('uoms', 'uoms.id', '=', 'sales_order_items.uom_id');

        if (! empty($filters['item_id'])) {
            $query->where('sales_order_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['sales_order_id'])) {
            $query->where('sales_order_items.sales_order_id', $filters['sales_order_id']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('sales_orders.party_id', $filters['party_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('sales_orders.status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('sales_orders.order_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('sales_orders.order_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('sales_orders.order_number', 'like', "%{$filters['search']}%")
                    ->orWhere('party.party_name', 'like', "%{$filters['search']}%");
            });
        }

        return $query->latest('sales_order_items.id')->paginate($perPage);
    }
}

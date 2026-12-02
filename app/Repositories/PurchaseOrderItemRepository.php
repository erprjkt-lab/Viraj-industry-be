<?php

namespace App\Repositories;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;

class PurchaseOrderItemRepository
{
    protected $model;

    public function __construct(PurchaseOrderItem $model)
    {
        $this->model = $model;
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'purchase_order_items.id',
                'purchase_order_items.purchase_order_id',
                'purchase_orders.po_number',
                'purchase_orders.po_date',
                'purchase_orders.status as po_status',
                'purchase_orders.supplier_id',
                'supplier.party_name as supplier_name',
                'purchase_order_items.supplier_quotation_item_id',
                'purchase_order_items.purchase_enquiry_item_id',
                'purchase_order_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'item_master.batch_tracking',
                'item_master.heat_tracking',
                'item_master.serial_tracking',
                'purchase_order_items.ordered_qty',
                'purchase_order_items.received_qty',
                'purchase_order_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'purchase_order_items.rate',
                'purchase_order_items.discount_percent',
                'purchase_order_items.discount_amount',
                'purchase_order_items.tax_percent',
                'purchase_order_items.tax_amount',
                'purchase_order_items.line_total',
                'purchase_order_items.delivery_date',
                'purchase_order_items.remarks',
            ])
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->whereNull('purchase_orders.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'purchase_order_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('party_master as supplier', 'supplier.id', '=', 'purchase_orders.supplier_id')
            ->leftJoin('uoms', 'uoms.id', '=', 'purchase_order_items.uom_id');

        if (! empty($filters['item_id'])) {
            $query->where('purchase_order_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['purchase_order_id'])) {
            $query->where('purchase_order_items.purchase_order_id', $filters['purchase_order_id']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('purchase_orders.supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('purchase_orders.status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('purchase_orders.po_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('purchase_orders.po_date', '<=', $filters['to_date']);
        }

        // GRN "which PO lines still need receiving" view: approved-and-onward
        // (never a still-unapproved PO) but not yet fully received or past
        // receiving (closed/cancelled), with actual outstanding qty on the line.
        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('purchase_orders.po_number', 'like', "%{$filters['search']}%")
                    ->orWhere('item_master.item_code', 'like', "%{$filters['search']}%")
                    ->orWhere('item_master.item_name', 'like', "%{$filters['search']}%");
            });
        }

        if (! empty($filters['pending_only'])) {
            $query->whereIn('purchase_orders.status', [
                PurchaseOrder::STATUS_APPROVED,
                PurchaseOrder::STATUS_SENT,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ])->whereColumn('purchase_order_items.received_qty', '<', 'purchase_order_items.ordered_qty');
        }

        return $query->latest('purchase_order_items.id')->paginate($perPage);
    }
}

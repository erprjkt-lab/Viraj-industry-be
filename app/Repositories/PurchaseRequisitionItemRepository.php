<?php

namespace App\Repositories;

use App\Models\PurchaseRequisitionItem;

class PurchaseRequisitionItemRepository
{
    protected $model;

    public function __construct(PurchaseRequisitionItem $model)
    {
        $this->model = $model;
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'purchase_requisition_items.id',
                'purchase_requisition_items.purchase_requisition_id',
                'purchase_requisitions.requisition_number',
                'purchase_requisitions.requisition_date',
                'purchase_requisitions.status as requisition_status',
                'purchase_requisitions.priority',
                'purchase_requisitions.department_id',
                'department.name as department_name',
                'purchase_requisition_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'purchase_requisition_items.item_description',
                'purchase_requisition_items.required_qty',
                'purchase_requisition_items.pending_qty',
                'purchase_requisition_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'purchase_requisition_items.required_date',
                'purchase_requisition_items.remarks',
            ])
            ->join('purchase_requisitions', 'purchase_requisitions.id', '=', 'purchase_requisition_items.purchase_requisition_id')
            ->whereNull('purchase_requisitions.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'purchase_requisition_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('departments as department', 'department.id', '=', 'purchase_requisitions.department_id')
            ->leftJoin('uoms', 'uoms.id', '=', 'purchase_requisition_items.uom_id');

        if (! empty($filters['item_id'])) {
            $query->where('purchase_requisition_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['purchase_requisition_id'])) {
            $query->where('purchase_requisition_items.purchase_requisition_id', $filters['purchase_requisition_id']);
        }

        if (! empty($filters['department_id'])) {
            $query->where('purchase_requisitions.department_id', $filters['department_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('purchase_requisitions.status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('purchase_requisitions.requisition_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('purchase_requisitions.requisition_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['pending_only'])) {
            $query->where('purchase_requisition_items.pending_qty', '>', 0)
                ->whereIn('purchase_requisitions.status', [
                    \App\Models\PurchaseRequisition::STATUS_APPROVED,
                ]);
        }

        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('purchase_requisitions.requisition_number', 'like', "%{$filters['search']}%")
                    ->orWhere('item_master.item_code', 'like', "%{$filters['search']}%")
                    ->orWhere('item_master.item_name', 'like', "%{$filters['search']}%");
            });
        }

        return $query->latest('purchase_requisition_items.id')->paginate($perPage);
    }
}

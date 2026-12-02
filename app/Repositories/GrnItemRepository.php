<?php

namespace App\Repositories;

use App\Models\GrnItem;
use Illuminate\Support\Facades\DB;

class GrnItemRepository
{
    protected $model;

    public function __construct(GrnItem $model)
    {
        $this->model = $model;
    }

    public function lockById(int $id): GrnItem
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
                'grn_items.id',
                'grn_items.grn_id',
                'grn.grn_no',
                'grn.grn_date',
                'grn.supplier_id',
                'supplier.party_name as supplier_name',
                'grn_items.po_item_id',
                'po.po_number',
                'grn_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'grn_items.grade_id',
                'material_grades.material_grade',
                'grn_items.received_qty',
                'grn_items.commercial_unit',
                'grn_items.commercial_qty',
                'grn_items.rate',
                'grn_items.batch_no',
                'grn_items.heat_no',
                'grn_items.heat_verified',
                'grn_items.serial_no',
                'grn_items.location_id',
                'location_master.code as location_code',
                'location_master.name as location_name',
                'grn_items.accepted_qty',
                'grn_items.billed_qty',
                'grn_items.rejected_qty',
                'grn_items.short_qty',
                'grn_items.inspected_by',
                'grn_items.inspected_at',
                'grn_items.test_report_id',
                'grn_items.stock_movement_id',
                'grn_items.line_status',
                'grn_items.remark',
                DB::raw('EXISTS(SELECT 1 FROM inspection_reports WHERE inspection_reports.grn_item_id = grn_items.id) as has_inspection_report'),
                DB::raw('EXISTS(SELECT 1 FROM inspection_reports WHERE inspection_reports.grn_item_id = grn_items.id AND inspection_reports.report_type = 3 AND inspection_reports.status = 2 AND inspection_reports.deleted_at IS NULL) as has_approved_inspection_report'),
            ])
            ->join('grn', 'grn.id', '=', 'grn_items.grn_id')
            ->whereNull('grn.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'grn_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('party_master as supplier', 'supplier.id', '=', 'grn.supplier_id')
            ->leftJoin('purchase_order_items as po_item', 'po_item.id', '=', 'grn_items.po_item_id')
            ->leftJoin('purchase_orders as po', 'po.id', '=', 'po_item.purchase_order_id')
            ->leftJoin('material_grades', 'material_grades.id', '=', 'grn_items.grade_id')
            ->leftJoin('location_master', 'location_master.id', '=', 'grn_items.location_id');

        if (! empty($filters['item_id'])) {
            $query->where('grn_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['grn_id'])) {
            $query->where('grn_items.grn_id', $filters['grn_id']);
        }

        if (isset($filters['line_status'])) {
            $query->where('grn_items.line_status', $filters['line_status']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('grn.supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('grn.grn_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('grn.grn_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['item_type'])) {
            $query->where('item_master.item_type', $filters['item_type']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('item_master.item_name', 'like', "%{$search}%")
                    ->orWhere('item_master.item_code', 'like', "%{$search}%")
                    ->orWhere('grn.grn_no', 'like', "%{$search}%")
                    ->orWhere('grn_items.batch_no', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['pending_billing'])) {
            $query->whereColumn('grn_items.accepted_qty', '>', 'grn_items.billed_qty');
        }

        return $query->latest('grn_items.id')->paginate($perPage);
    }
}

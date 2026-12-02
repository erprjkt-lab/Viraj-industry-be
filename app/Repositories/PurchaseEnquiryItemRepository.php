<?php

namespace App\Repositories;

use App\Models\PurchaseEnquiryItem;
use App\Models\PurchaseEnquiry;

class PurchaseEnquiryItemRepository
{
    protected $model;

    public function __construct(PurchaseEnquiryItem $model)
    {
        $this->model = $model;
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'purchase_enquiry_items.id',
                'purchase_enquiry_items.purchase_enquiry_id',
                'purchase_enquiries.enquiry_number',
                'purchase_enquiries.enquiry_date',
                'purchase_enquiries.enquiry_due_date',
                'purchase_enquiries.priority',
                'purchase_enquiries.status as enquiry_status',
                'purchase_enquiry_items.purchase_requisition_item_id',
                'purchase_enquiry_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'purchase_enquiry_items.item_description',
                'purchase_enquiry_items.required_qty',
                'purchase_enquiry_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'purchase_enquiry_items.required_date',
                'purchase_enquiry_items.preferred_delivery_date',
                'purchase_enquiry_items.remarks',
                'purchase_orders.id as purchase_order_id',
                'purchase_orders.po_number as purchase_order_number',
            ])
            ->join('purchase_enquiries', 'purchase_enquiries.id', '=', 'purchase_enquiry_items.purchase_enquiry_id')
            ->whereNull('purchase_enquiries.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'purchase_enquiry_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('uoms', 'uoms.id', '=', 'purchase_enquiry_items.uom_id')
            ->leftJoin('purchase_orders', function ($join) {
                $join->on('purchase_orders.purchase_enquiry_id', '=', 'purchase_enquiry_items.purchase_enquiry_id')
                    ->whereNull('purchase_orders.deleted_at');
            });

        if (! empty($filters['item_id'])) {
            $query->where('purchase_enquiry_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['purchase_enquiry_id'])) {
            $query->where('purchase_enquiry_items.purchase_enquiry_id', $filters['purchase_enquiry_id']);
        }

        if (! empty($filters['status'])) {
            $statuses = is_array($filters['status']) ? $filters['status'] : explode(',', (string) $filters['status']);
            $query->whereIn('purchase_enquiries.status', $statuses);
        }

        if (! empty($filters['priority'])) {
            $query->where('purchase_enquiries.priority', $filters['priority']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('purchase_enquiries.enquiry_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('purchase_enquiries.enquiry_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('purchase_enquiries.enquiry_number', 'like', "%{$search}%")
                    ->orWhere('item_master.item_name', 'like', "%{$search}%")
                    ->orWhereExists(function ($sub) use ($search) {
                        $sub->selectRaw('1')
                            ->from('purchase_enquiry_suppliers')
                            ->join('party_master', 'party_master.id', '=', 'purchase_enquiry_suppliers.supplier_id')
                            ->whereColumn('purchase_enquiry_suppliers.purchase_enquiry_id', 'purchase_enquiry_items.purchase_enquiry_id')
                            ->whereNull('purchase_enquiry_suppliers.deleted_at')
                            ->where('party_master.party_name', 'like', "%{$search}%");
                    });
            });
        }

        return $query->distinct()->latest('purchase_enquiry_items.id')->paginate($perPage);
    }

    // Counts per enquiry status, honoring the same filters as the list
    // (minus status itself), so quick-filter tabs stay correct past page 1.
    public function countsByStatus(array $filters): array
    {
        $query = $this->model->query()
            ->join('purchase_enquiries', 'purchase_enquiries.id', '=', 'purchase_enquiry_items.purchase_enquiry_id')
            ->whereNull('purchase_enquiries.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'purchase_enquiry_items.item_id')
            ->whereNull('item_master.deleted_at');

        if (! empty($filters['item_id'])) {
            $query->where('purchase_enquiry_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['purchase_enquiry_id'])) {
            $query->where('purchase_enquiry_items.purchase_enquiry_id', $filters['purchase_enquiry_id']);
        }

        if (! empty($filters['priority'])) {
            $query->where('purchase_enquiries.priority', $filters['priority']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('purchase_enquiries.enquiry_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('purchase_enquiries.enquiry_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('purchase_enquiries.enquiry_number', 'like', "%{$search}%")
                    ->orWhere('item_master.item_name', 'like', "%{$search}%")
                    ->orWhereExists(function ($sub) use ($search) {
                        $sub->selectRaw('1')
                            ->from('purchase_enquiry_suppliers')
                            ->join('party_master', 'party_master.id', '=', 'purchase_enquiry_suppliers.supplier_id')
                            ->whereColumn('purchase_enquiry_suppliers.purchase_enquiry_id', 'purchase_enquiry_items.purchase_enquiry_id')
                            ->whereNull('purchase_enquiry_suppliers.deleted_at')
                            ->where('party_master.party_name', 'like', "%{$search}%");
                    });
            });
        }

        $counts = (clone $query)
            ->distinct()
            ->selectRaw('purchase_enquiries.status, count(distinct purchase_enquiry_items.id) as total')
            ->groupBy('purchase_enquiries.status')
            ->pluck('total', 'status');

        $result = [];
        foreach (PurchaseEnquiry::STATUSES as $status) {
            $result[strtolower($status)] = (int) ($counts[$status] ?? 0);
        }
        $result['all'] = (int) $counts->sum();

        return $result;
    }
}

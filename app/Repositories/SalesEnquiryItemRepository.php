<?php

namespace App\Repositories;

use App\Models\SalesEnquiryItem;

class SalesEnquiryItemRepository
{
    protected $model;

    public function __construct(SalesEnquiryItem $model)
    {
        $this->model = $model;
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'sales_enquiry_items.id',
                'sales_enquiry_items.sales_enquiry_id',
                'sales_enquiries.enquiry_number',
                'sales_enquiries.enquiry_date',
                'sales_enquiries.status as enquiry_status',
                'sales_enquiries.party_id',
                'party_master.party_name',
                'sales_enquiry_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'sales_enquiry_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'sales_enquiry_items.qty',
                'sales_enquiry_items.annual_volume',
                'sales_enquiry_items.drawing_no',
                'sales_enquiry_items.process_route',
                'sales_enquiry_items.fg_weight',
                'sales_enquiry_items.gross_weight',
                'sales_enquiry_items.drawing_received',
                'sales_enquiry_items.feasible_status',
                'sales_enquiry_items.item_remark',
                'sales_enquiry_items.status as item_status',
            ])
            ->join('sales_enquiries', 'sales_enquiries.id', '=', 'sales_enquiry_items.sales_enquiry_id')
            ->whereNull('sales_enquiries.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'sales_enquiry_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('party_master', 'party_master.id', '=', 'sales_enquiries.party_id')
            ->leftJoin('uoms', 'uoms.id', '=', 'sales_enquiry_items.uom_id');

        if (! empty($filters['item_id'])) {
            $query->where('sales_enquiry_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['sales_enquiry_id'])) {
            $query->where('sales_enquiry_items.sales_enquiry_id', $filters['sales_enquiry_id']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('sales_enquiries.party_id', $filters['party_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('sales_enquiries.status', $filters['status']);
        }

        if (! empty($filters['feasible_status'])) {
            $query->where('sales_enquiry_items.feasible_status', $filters['feasible_status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('sales_enquiries.enquiry_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('sales_enquiries.enquiry_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('sales_enquiries.enquiry_number', 'like', "%{$search}%")
                    ->orWhere('item_master.item_code', 'like', "%{$search}%")
                    ->orWhere('item_master.item_name', 'like', "%{$search}%")
                    ->orWhere('party_master.party_name', 'like', "%{$search}%");
            });
        }

        return $query->latest('sales_enquiry_items.id')->paginate($perPage);
    }
}

<?php

namespace App\Repositories;

use App\Models\SalesInvoiceItem;

class SalesInvoiceItemRepository
{
    protected $model;

    const EAGER_LOADS = ['item', 'uom', 'deliveryChallanItem', 'stocks.location'];

    public function __construct(SalesInvoiceItem $model)
    {
        $this->model = $model;
    }

    public function create(array $data): SalesInvoiceItem
    {
        $item = $this->model->create($data);

        return $item->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): SalesInvoiceItem
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByInvoice(int $salesInvoiceId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('sales_invoice_id', $salesInvoiceId)
            ->latest()
            ->get();
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()
            ->select([
                'sales_invoice_items.id',
                'sales_invoice_items.sales_invoice_id',
                'sales_invoices.invoice_number',
                'sales_invoices.invoice_date',
                'sales_invoices.status as invoice_status',
                'sales_invoices.sales_order_id',
                'sales_invoices.party_id',
                'party_master.party_name',
                'sales_invoice_items.delivery_challan_item_id',
                'sales_invoice_items.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_master.item_type',
                'sales_invoice_items.uom_id',
                'uoms.name as uom_name',
                'uoms.code as uom_code',
                'sales_invoice_items.qty',
                'sales_invoice_items.rate',
                'sales_invoice_items.challan_rate',
                'sales_invoice_items.discount_percent',
                'sales_invoice_items.discount_amount',
                'sales_invoice_items.tax_percent',
                'sales_invoice_items.tax_amount',
                'sales_invoice_items.line_total',
                'sales_invoice_items.item_remark',
            ])
            ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_items.sales_invoice_id')
            ->whereNull('sales_invoices.deleted_at')
            ->join('item_master', 'item_master.id', '=', 'sales_invoice_items.item_id')
            ->whereNull('item_master.deleted_at')
            ->leftJoin('party_master', 'party_master.id', '=', 'sales_invoices.party_id')
            ->leftJoin('uoms', 'uoms.id', '=', 'sales_invoice_items.uom_id');

        if (! empty($filters['item_id'])) {
            $query->where('sales_invoice_items.item_id', $filters['item_id']);
        }

        if (! empty($filters['sales_invoice_id'])) {
            $query->where('sales_invoice_items.sales_invoice_id', $filters['sales_invoice_id']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('sales_invoices.party_id', $filters['party_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('sales_invoices.status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('sales_invoices.invoice_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('sales_invoices.invoice_date', '<=', $filters['to_date']);
        }

        return $query->latest('sales_invoice_items.id')->paginate($perPage);
    }
}

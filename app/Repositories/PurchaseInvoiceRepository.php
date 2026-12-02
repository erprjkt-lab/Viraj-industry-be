<?php

namespace App\Repositories;

use App\Models\PurchaseInvoice;
use App\Services\DocumentSequenceService;

class PurchaseInvoiceRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = [
        'supplier',
        'items.item',
        'items.uom',
        'items.grnItem',
    ];

    public function __construct(PurchaseInvoice $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): PurchaseInvoice
    {
        $data['invoice_number'] = $this->nextInvoiceNumber();
        $invoice = $this->model->create($data);

        return $invoice->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): PurchaseInvoice
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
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
            $query->whereDate('invoice_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('invoice_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('supplier_invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($p) => $p->where('party_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $data): PurchaseInvoice
    {
        $invoice = $this->findById($id);
        $invoice->update($data);

        return $invoice->fresh(self::EAGER_LOADS);
    }

    public function delete(int $id): void
    {
        $this->findById($id)->delete();
    }

    protected function nextInvoiceNumber(): string
    {
        return $this->sequences->next('purchase_invoice', 'PI-', 4);
    }
}

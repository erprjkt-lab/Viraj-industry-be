<?php

namespace App\Repositories;

use App\Models\SalesInvoice;
use App\Services\DocumentSequenceService;

class SalesInvoiceRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = [
        'party',
        'salesOrder',
        'items.item',
        'items.uom',
        'items.deliveryChallanItem',
        'items.stocks.location',
    ];

    public function __construct(SalesInvoice $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $data): SalesInvoice
    {
        $data['invoice_number'] = $this->nextInvoiceNumber();
        $invoice = $this->model->create($data);

        return $invoice->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): SalesInvoice
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', $filters['party_id']);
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
                    ->orWhereHas('party', fn ($p) => $p->where('party_name', 'like', "%{$search}%"))
                    ->orWhereHas('items.item', fn ($i) => $i->where('item_name', 'like', "%{$search}%")
                        ->orWhere('item_code', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function update(int $id, array $data): SalesInvoice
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
        return $this->sequences->next('sales_invoice', 'SI-', 4);
    }
}

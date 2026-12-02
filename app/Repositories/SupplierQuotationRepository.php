<?php

namespace App\Repositories;

use App\Models\SupplierQuotation;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class SupplierQuotationRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'items.uom', 'purchaseEnquirySupplier.supplier'];

    public function __construct(SupplierQuotation $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $supplierQuotation = $this->model->create($headerData);
            $supplierQuotation->items()->createMany($items);

            return $supplierQuotation->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByEnquiry(int $purchaseEnquiryId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('purchase_enquiry_id', $purchaseEnquiryId)
            ->latest()
            ->get();
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $supplierQuotation = $this->findById($id);
            $supplierQuotation->update($headerData);

            if ($items !== null) {
                $supplierQuotation->items()->delete();
                $supplierQuotation->items()->createMany($items);
            }

            return $supplierQuotation->fresh(self::EAGER_LOADS);
        });
    }

    public function nextQuotationNumber(): string
    {
        return $this->sequences->next('supplier_quotation', 'SQ-', 4);
    }
}

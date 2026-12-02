<?php

namespace App\Repositories;

use App\Models\PurchaseInvoiceItem;

class PurchaseInvoiceItemRepository
{
    protected $model;

    const EAGER_LOADS = ['item', 'uom', 'grnItem'];

    public function __construct(PurchaseInvoiceItem $model)
    {
        $this->model = $model;
    }

    public function create(array $data): PurchaseInvoiceItem
    {
        $item = $this->model->create($data);

        return $item->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): PurchaseInvoiceItem
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }
}

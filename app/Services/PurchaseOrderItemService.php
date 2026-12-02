<?php

namespace App\Services;

use App\Repositories\PurchaseOrderItemRepository;

class PurchaseOrderItemService
{
    public function __construct(protected PurchaseOrderItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }
}

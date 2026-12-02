<?php

namespace App\Services;

use App\Repositories\PurchaseRequisitionItemRepository;

class PurchaseRequisitionItemService
{
    public function __construct(protected PurchaseRequisitionItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }
}

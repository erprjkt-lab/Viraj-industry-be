<?php

namespace App\Services;

use App\Repositories\SalesOrderItemRepository;

class SalesOrderItemService
{
    public function __construct(protected SalesOrderItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15, bool $withJobCardQty = false)
    {
        return $this->repo->findAll($filters, $perPage, $withJobCardQty);
    }

    public function getProductionStatus(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage, true);
    }
}

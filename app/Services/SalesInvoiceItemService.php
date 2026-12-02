<?php

namespace App\Services;

use App\Repositories\SalesInvoiceItemRepository;

class SalesInvoiceItemService
{
    public function __construct(protected SalesInvoiceItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }
}

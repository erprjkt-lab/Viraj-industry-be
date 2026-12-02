<?php

namespace App\Services;

use App\Repositories\SalesEnquiryItemRepository;

class SalesEnquiryItemService
{
    public function __construct(protected SalesEnquiryItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }
}

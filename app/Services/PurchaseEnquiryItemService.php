<?php

namespace App\Services;

use App\Repositories\PurchaseEnquiryItemRepository;

class PurchaseEnquiryItemService
{
    public function __construct(protected PurchaseEnquiryItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getCounts(array $filters): array
    {
        return $this->repo->countsByStatus($filters);
    }
}

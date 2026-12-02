<?php

namespace App\Services;

use App\Repositories\DeliveryChallanItemRepository;

class DeliveryChallanItemService
{
    public function __construct(protected DeliveryChallanItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }
}

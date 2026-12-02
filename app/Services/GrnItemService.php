<?php

namespace App\Services;

use App\Repositories\GrnItemRepository;

class GrnItemService
{
    public function __construct(protected GrnItemRepository $repo)
    {
    }

    public function getItems(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }
}

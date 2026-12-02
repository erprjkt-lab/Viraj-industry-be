<?php

namespace App\Services;

use App\Repositories\ProductionReceiptRepository;

class ProductionReceiptService
{
    public function __construct(protected ProductionReceiptRepository $repo)
    {
    }

    public function getReceiptsForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }
}

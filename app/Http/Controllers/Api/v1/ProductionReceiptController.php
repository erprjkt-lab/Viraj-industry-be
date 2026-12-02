<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ProductionReceiptResource;
use App\Models\JobCard;
use App\Services\ProductionReceiptService;

class ProductionReceiptController extends ApiController
{
    public function __construct(private ProductionReceiptService $productionReceiptService)
    {
        $this->middleware('permission:read job-cards')->only(['index']);
    }

    public function index(JobCard $jobCard)
    {
        $receipts = $this->productionReceiptService->getReceiptsForJobCard($jobCard->id);

        return $this->success('Production receipts retrieved', ProductionReceiptResource::collection($receipts));
    }
}

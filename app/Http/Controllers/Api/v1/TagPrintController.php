<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\GrnItem;
use App\Models\InspectionReport;
use App\Models\JobCard;
use App\Models\JobCardChallanItem;
use App\Models\JobCardMovement;
use App\Models\Location;
use App\Models\MaterialIssue;
use App\Models\ProcessLog;
use App\Models\ProductionReceipt;
use App\Models\Rejection;
use App\Services\TagPrintService;

class TagPrintController extends ApiController
{
    public function __construct(private TagPrintService $tagPrintService)
    {
        $this->middleware('permission:read grn')->only(['grnBatch']);
        $this->middleware('permission:read job-cards')->only(['jobCardTravel', 'jobCardMovement', 'processLog', 'rejection']);
        $this->middleware('permission:read stock-issues')->only(['materialIssue']);
        $this->middleware('permission:read job-card-challans')->only(['outsourceItem']);
        $this->middleware('permission:read stock')->only(['fgStock']);
        $this->middleware('permission:read ipr|read fir|read iir')->only(['inspectionResult']);
        $this->middleware('permission:read locations')->only(['locationBin']);
    }

    public function grnBatch(GrnItem $grnItem)
    {
        return $this->tagPrintService->grnBatch($grnItem)->stream("grn-batch-{$grnItem->id}.pdf");
    }

    public function jobCardTravel(JobCard $jobCard)
    {
        return $this->tagPrintService->jobCardTravel($jobCard)->stream("travel-{$jobCard->job_card_number}.pdf");
    }

    public function jobCardMovement(JobCardMovement $movement)
    {
        return $this->tagPrintService->jobCardMovement($movement)->stream("movement-{$movement->id}.pdf");
    }

    public function processLog(ProcessLog $processLog)
    {
        return $this->tagPrintService->processLog($processLog)->stream("log-{$processLog->id}.pdf");
    }

    public function rejection(Rejection $rejection)
    {
        return $this->tagPrintService->rejection($rejection)->stream("rejection-{$rejection->id}.pdf");
    }

    public function materialIssue(MaterialIssue $materialIssue)
    {
        return $this->tagPrintService->materialIssue($materialIssue)->stream("material-issue-{$materialIssue->id}.pdf");
    }

    public function outsourceItem(JobCardChallanItem $challanItem)
    {
        return $this->tagPrintService->outsourceChallanItem($challanItem)->stream("outsource-item-{$challanItem->id}.pdf");
    }

    public function fgStock(ProductionReceipt $productionReceipt)
    {
        return $this->tagPrintService->finishedGoodsStock($productionReceipt)->stream("fg-stock-{$productionReceipt->id}.pdf");
    }

    public function inspectionResult(InspectionReport $inspectionReport)
    {
        return $this->tagPrintService->inspectionResult($inspectionReport)->stream("inspection-{$inspectionReport->id}.pdf");
    }

    public function locationBin(Location $location)
    {
        return $this->tagPrintService->locationBin($location)->stream("location-{$location->id}.pdf");
    }
}

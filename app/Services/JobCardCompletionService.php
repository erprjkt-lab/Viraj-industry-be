<?php

namespace App\Services;

use App\Models\JobCard;
use App\Repositories\ProductionReceiptRepository;
use App\Repositories\RejectionRepository;

class JobCardCompletionService
{
    public function __construct(
        protected ProductionReceiptRepository $productionReceiptRepo,
        protected RejectionRepository $rejectionRepo
    ) {
    }

    // A job card is done once every unit of its ordered_qty is settled: either
    // received into store, or permanently written off via an approved Reject
    // decision. Rework qty doesn't count here — it only counts once it comes
    // back around as a store receipt. Single shared check so every caller
    // (movements, qty revisions, rejection review approval) completes a job
    // card the same way.
    public function maybeComplete(JobCard $jobCard): void
    {
        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            return;
        }

        $received = $this->productionReceiptRepo->sumReceivedForJobCard($jobCard->id);
        $finalRejected = $this->rejectionRepo->sumFinalRejectedQtyForJobCard($jobCard->id);

        if ($received + $finalRejected + 0.001 >= (float) $jobCard->ordered_qty) {
            $jobCard->update(['status' => JobCard::STATUS_COMPLETED]);
        }
    }
}

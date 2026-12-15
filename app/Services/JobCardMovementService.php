<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\StockMovement;
use App\Repositories\JobCardAcceptanceRepository;
use App\Repositories\JobCardMovementRepository;
use App\Repositories\ProcessLogRepository;
use App\Repositories\ProductionReceiptRepository;
use App\Repositories\RejectionRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobCardMovementService
{
    public function __construct(
        protected JobCardMovementRepository $repo,
        protected ProcessLogRepository $processLogRepo,
        protected JobCardAcceptanceRepository $acceptanceRepo,
        protected ProductionReceiptRepository $productionReceiptRepo,
        protected RejectionRepository $rejectionRepo,
        protected StockService $stockService
    ) {
    }

    public function createMovement(int $jobCardId, array $data)
    {
        $jobCard = JobCard::with('routes')->findOrFail($jobCardId);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and can no longer be moved.',
            ]);
        }

        $fromProcessId = (int) $data['from_process_id'];
        $toProcessId = isset($data['to_process_id']) ? (int) $data['to_process_id'] : null;
        $movedQty = (float) $data['moved_qty'];
        $isRework = (bool) ($data['is_rework'] ?? false);

        $logged = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, $fromProcessId);
        $producedAtFrom = $isRework ? $logged['rework']['ok'] : $logged['regular']['ok'];
        $alreadyMovedOut = $this->repo->sumMovedQtyFromProcess($jobCard->id, $fromProcessId, $isRework);
        $available = $producedAtFrom - $alreadyMovedOut;

        if ($movedQty > $available + 0.001) {
            $bucketLabel = $isRework ? 'rework' : 'regular';
            throw ValidationException::withMessages([
                'moved_qty' => "Moved quantity exceeds the available {$bucketLabel} balance at this process ({$available}).",
            ]);
        }

        // Moving out of the job card's LAST route step means "into store" —
        // there's no next process, so to_process_id is left null and this also
        // performs the stock-in (same as any other explicit move, just the
        // destination is the warehouse instead of another process).
        $lastSequenceNo = $jobCard->routes->max('sequence_no');
        $fromRouteStep = $jobCard->routes->firstWhere('process_id', $fromProcessId);
        $isLastStep = $fromRouteStep && (int) $fromRouteStep->sequence_no === (int) $lastSequenceNo;

        if ($toProcessId === null && ! $isLastStep) {
            throw ValidationException::withMessages([
                'to_process_id' => 'to_process_id is required unless moving out of the last route step.',
            ]);
        }

        return DB::transaction(function () use ($jobCard, $data, $isRework, $toProcessId, $movedQty) {
            $stockMovementId = null;

            if ($toProcessId === null) {
                $stockInParams = [
                    'item_id' => $jobCard->item_id,
                    'location_id' => $jobCard->output_location_id,
                    'qty' => $movedQty,
                    'transaction_type' => StockMovement::TYPE_PRODUCTION_RECEIPT,
                    'trans_id' => $jobCard->id,
                    'trans_item_id' => 0,
                ];

                if ($jobCard->item?->batch_tracking) {
                    $stockInParams['batch_no'] = $jobCard->job_card_number;
                }

                $stockMovement = $this->stockService->stockIn($stockInParams);
                $stockMovementId = $stockMovement->id;

                $this->productionReceiptRepo->create([
                    'job_card_id' => $jobCard->id,
                    'process_log_id' => null,
                    'item_id' => $jobCard->item_id,
                    'store_location_id' => $jobCard->output_location_id,
                    'received_qty' => $movedQty,
                    'received_at' => $data['moved_at'] ?? now(),
                    'stock_movement_id' => $stockMovementId,
                ]);

                // Total finished-goods qty received into store (regular + rework
                // combined — a reworked unit that finally made it to store counts
                // the same as one that never needed rework) reaching ordered_qty is
                // what "done" means for a job card; nothing else ever sets this.
                $totalReceived = $this->productionReceiptRepo->sumReceivedForJobCard($jobCard->id);

                if ($totalReceived + 0.001 >= (float) $jobCard->ordered_qty
                    && ! $this->rejectionRepo->hasPendingForJobCard($jobCard->id)) {
                    $jobCard->update(['status' => JobCard::STATUS_COMPLETED]);
                }
            }

            $movement = $this->repo->create([
                'job_card_id' => $jobCard->id,
                'from_process_id' => $data['from_process_id'],
                'to_process_id' => $toProcessId,
                'is_rework' => $isRework,
                'moved_qty' => $movedQty,
                'moved_at' => $data['moved_at'] ?? now(),
                'moved_by' => Auth::id(),
                'stock_movement_id' => $stockMovementId,
            ]);

            if ($toProcessId !== null) {
                $jobCard->update(['current_process_id' => $toProcessId]);
            }

            return $movement;
        });
    }

    public function getMovementsForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    /**
     * Full process-wise summary (Unaccepted / In / OK / Rejected / Pending / To
     * Move) for every process on the job card's route, computed twice over —
     * once for "regular" (normal forward flow) and once for "rework" (qty tied
     * to a rejection_review_id, either as a returning movement or a process log
     * citing inbound_rework_review_id). The two are never mixed: a rework return
     * into an earlier process (e.g. Milling reject sent back to Cutting) only
     * ever shows up under that process's 'rework' block, never bleeding into
     * 'regular' even though both target the same process_id.
     *
     * The last route step works exactly like any other: "to_move" is OK qty
     * minus qty moved out (sumOutByBucket), where "moved out" now includes
     * moves with a null to_process_id (received into store) — no special case
     * needed here.
     *
     * @return array{regular: array<int, array>, rework: array<int, array>}
     */
    public function getProcessSummary(int $jobCardId): array
    {
        $jobCard = JobCard::with('routes.process')->findOrFail($jobCardId);

        $regular = [];
        $rework = [];
        $firstSequenceNo = $jobCard->routes->min('sequence_no');

        foreach ($jobCard->routes->sortBy('sequence_no') as $route) {
            $processId = (int) $route->process_id;
            $isFirstStep = (int) $route->sequence_no === (int) $firstSequenceNo;

            $in = $this->repo->sumInByBucket($jobCardId, $processId);
            $accepted = $this->repo->sumAcceptedByBucket($jobCardId, $processId);
            $acceptedQtyOnly = $this->repo->sumAcceptedQtyByBucket($jobCardId, $processId);
            $out = $this->repo->sumOutByBucket($jobCardId, $processId);
            $logged = $this->processLogRepo->sumByProcessAndBucket($jobCardId, $processId);

            foreach (['regular', 'rework'] as $bucket) {
                $okQty = $logged[$bucket]['ok'];
                $loggedTotal = $okQty + $logged[$bucket]['rejected'] + $logged[$bucket]['bypassed'];
                $acceptedQty = $accepted[$bucket];

                // short_qty is excluded here: a short unit never physically arrived,
                // so it must not inflate the "ready to work on" queue. The first route
                // step never receives a job_card_movement at all (its material comes
                // from a store issue, not a move), so its own regular-bucket pending
                // would always compute to 0 — seed it with ordered_qty instead so the
                // whole order is the work queue until logged.
                $pendingBasis = $isFirstStep && $bucket === 'regular'
                    ? (float) $jobCard->ordered_qty
                    : $acceptedQtyOnly[$bucket];

                $row = [
                    'process_id' => $processId,
                    'process_name' => $route->process?->process_name,
                    'sequence_no' => (int) $route->sequence_no,
                    'current' => (int) $jobCard->current_process_id === $processId,
                    'unaccepted' => round(max(0, $in[$bucket] - $acceptedQty), 3),
                    'in' => round($in[$bucket], 3),
                    'ok' => round($okQty, 3),
                    'rejected' => round($logged[$bucket]['rejected'], 3),
                    'pending' => round(max(0, $pendingBasis - $loggedTotal), 3),
                    'to_move' => round(max(0, $okQty - $out[$bucket]), 3),
                ];

                if ($bucket === 'regular') {
                    $regular[] = $row;
                } else {
                    $rework[] = $row;
                }
            }
        }

        return ['regular' => $regular, 'rework' => $rework];
    }

    public function deleteMovement(int $id): void
    {
        $movement = $this->repo->findById($id);
        $jobCard = JobCard::findOrFail($movement->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its movements can no longer be reversed.',
            ]);
        }

        if ($movement->to_process_id === null) {
            // "Received into store" movement — reverse the stock-in instead of
            // the acceptance check (there's no acceptance step for the warehouse).
            if ($movement->stock_movement_id) {
                $stockMovement = StockMovement::findOrFail($movement->stock_movement_id);
                $balance = (float) $this->stockService->getBalance(
                    $stockMovement->item_id,
                    $stockMovement->location_id,
                    $stockMovement->batch_no,
                    $stockMovement->heat_no,
                    $stockMovement->serial_no
                );

                if ($balance + 0.001 < (float) $stockMovement->quantity) {
                    throw ValidationException::withMessages([
                        'movement_id' => "Cannot delete: only {$balance} of the {$stockMovement->quantity} received qty is still in stock (rest already moved/issued/sold).",
                    ]);
                }
            }

            DB::transaction(function () use ($movement) {
                if ($movement->stock_movement_id) {
                    $receipt = $this->productionReceiptRepo->findByStockMovement($movement->stock_movement_id);

                    if ($receipt) {
                        $this->productionReceiptRepo->delete($receipt->id);
                    }

                    $this->stockService->reverse($movement->stock_movement_id);
                }

                $this->repo->delete($movement->id);
            });

            return;
        }

        $accepted = $this->acceptanceRepo->sumAcceptedForPair(
            $jobCard->id,
            $movement->from_process_id,
            $movement->to_process_id
        );

        if ($accepted > 0.001) {
            throw ValidationException::withMessages([
                'movement_id' => "Cannot delete: {$accepted} qty already accepted between these processes. Delete the acceptance(s) first.",
            ]);
        }

        $this->repo->delete($id);
    }
}

<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Repositories\JobCardQtyRevisionRepository;
use App\Repositories\ProcessLogRepository;
use App\Repositories\ProductionReceiptRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobCardQtyRevisionService
{
    public function __construct(
        protected JobCardQtyRevisionRepository $repo,
        protected ProcessLogRepository $processLogRepo,
        protected JobCardChallanRequestService $challanRequestService,
        protected ProductionReceiptRepository $productionReceiptRepo,
        protected JobCardCompletionService $completionService
    ) {
    }

    public function revise(int $jobCardId, array $data)
    {
        $jobCard = JobCard::findOrFail($jobCardId);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'status' => 'A completed/closed job card\'s ordered quantity can no longer be revised.',
            ]);
        }

        $newQty = (float) $data['new_qty'];
        $qtyChanged = abs($newQty - (float) $jobCard->ordered_qty) > 0.0005;

        // The same revision can move the card to another sales order line, add
        // one, or (null) remove it. Only a key that's sent and differs counts.
        $newLineId = array_key_exists('sales_order_line_id', $data) && $data['sales_order_line_id'] !== null
            ? (int) $data['sales_order_line_id']
            : null;
        $salesOrderChanged = array_key_exists('sales_order_line_id', $data)
            && $newLineId !== $jobCard->sales_order_line_id;

        if (! $qtyChanged && ! $salesOrderChanged) {
            throw ValidationException::withMessages([
                'new_qty' => 'Change the quantity or the sales order.',
            ]);
        }

        // Picking an order makes the card that order's customer's; removing
        // the link leaves the customer as it was.
        $newPartyId = $jobCard->party_id;
        if ($salesOrderChanged && $newLineId !== null) {
            $newPartyId = $this->assertLinkableLine($jobCard, $newLineId)->salesOrder->party_id;
        }

        if ($qtyChanged) {
            $this->assertNotBelowStarted($jobCard, $newQty);
        }

        return DB::transaction(function () use ($jobCard, $data, $salesOrderChanged, $newLineId, $newPartyId) {
            $revision = $this->repo->create([
                'job_card_id' => $jobCard->id,
                'old_qty' => $jobCard->ordered_qty,
                'new_qty' => $data['new_qty'],
                'sales_order_changed' => $salesOrderChanged,
                'old_sales_order_line_id' => $salesOrderChanged ? $jobCard->sales_order_line_id : null,
                'new_sales_order_line_id' => $salesOrderChanged ? $newLineId : null,
                'old_party_id' => $salesOrderChanged ? $jobCard->party_id : null,
                'new_party_id' => $salesOrderChanged ? $newPartyId : null,
                'reason' => $data['reason'],
                'revised_by' => Auth::id(),
                'revised_at' => now(),
            ]);

            $jobCard->update(array_merge(
                ['ordered_qty' => $data['new_qty'], 'updated_by' => Auth::id()],
                $salesOrderChanged ? ['sales_order_line_id' => $newLineId, 'party_id' => $newPartyId] : [],
            ));

            if ($jobCard->status === JobCard::STATUS_IN_PROGRESS) {
                $this->completionService->maybeComplete($jobCard);
            }

            return $revision->load(JobCardQtyRevisionRepository::RELATIONS);
        });
    }

    /**
     * Set when the job cards on this card's sales order line now ask for more
     * than the line's ordered qty. A warning, not a block: producing extra
     * can be deliberate.
     */
    public function overAllocationWarning(int $jobCardId): ?string
    {
        $jobCard = JobCard::with('salesOrderLine.salesOrder')->findOrFail($jobCardId);
        $line = $jobCard->salesOrderLine;

        if (! $line) {
            return null;
        }

        $onJobCards = (float) JobCard::where('sales_order_line_id', $line->id)->sum('ordered_qty');
        $ordered = (float) $line->qty;

        if ($onJobCards <= $ordered + 0.0005) {
            return null;
        }

        $fmt = fn (float $v) => rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
        $orderNo = $line->salesOrder?->order_number ?? 'the sales order';

        return "Job cards on {$orderNo} now total {$fmt($onJobCards)}, more than its ordered {$fmt($ordered)}.";
    }

    /** The line exists, is for this card's item, and its order is confirmed. */
    protected function assertLinkableLine(JobCard $jobCard, int $lineId): SalesOrderItem
    {
        $line = SalesOrderItem::with('salesOrder')->find($lineId);

        if (! $line || ! $line->salesOrder) {
            throw ValidationException::withMessages([
                'sales_order_line_id' => 'The selected sales order line was not found.',
            ]);
        }

        if ((int) $line->item_id !== (int) $jobCard->item_id) {
            throw ValidationException::withMessages([
                'sales_order_line_id' => 'The selected sales order line is for a different item.',
            ]);
        }

        if ($line->salesOrder->status !== SalesOrder::STATUS_CONFIRMED) {
            throw ValidationException::withMessages([
                'sales_order_line_id' => 'Only a confirmed sales order can be linked.',
            ]);
        }

        return $line;
    }

    protected function assertNotBelowStarted(JobCard $jobCard, float $newQty): void
    {
        // Every regular log is capped at ordered_qty, so the new qty can't drop below
        // what's already started: the most any step has logged or sent out to a vendor.
        // That covers both done (in store) and still in progress.
        $started = $jobCard->routes->max(function ($route) use ($jobCard) {
            $bucket = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, $route->process_id)['regular'];

            return $bucket['ok'] + $bucket['rejected'] + $bucket['bypassed']
                + $this->challanRequestService->getClaimedBalance($jobCard->id, $route->process_id, false);
        }) ?? 0;

        if ($newQty + 0.001 < $started) {
            $done = $this->productionReceiptRepo->sumReceivedForJobCard($jobCard->id);
            $started = round(max($started, $done), 3);
            $done = round($done, 3);
            $inProgress = round($started - $done, 3);

            throw ValidationException::withMessages([
                'new_qty' => "Quantity must be at least {$started}: {$done} already done and {$inProgress} in progress.",
            ]);
        }
    }

    public function getRevisionsForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    public function deleteRevision(int $id): void
    {
        $revision = $this->repo->findById($id);
        $jobCard = JobCard::with('routes')->findOrFail($revision->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its quantity revisions can no longer be reversed.',
            ]);
        }

        $latest = $this->repo->findByJobCard($jobCard->id)->first();

        if (! $latest || $latest->id !== $revision->id) {
            throw ValidationException::withMessages([
                'revision_id' => 'Only the most recent quantity revision can be undone.',
            ]);
        }

        foreach ($jobCard->routes as $route) {
            // Only regular logs are checked against ordered_qty — rework re-processes
            // qty that already counted once on its first (regular) pass, so including
            // it here would double-count and block a legitimate undo.
            $bucket = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, $route->process_id)['regular'];
            $logged = $bucket['ok'] + $bucket['rejected'] + $bucket['bypassed'];

            if ($logged > (float) $revision->old_qty + 0.001) {
                throw ValidationException::withMessages([
                    'revision_id' => "Cannot undo: {$logged} qty already logged at a process, which exceeds the {$revision->old_qty} being restored.",
                ]);
            }
        }

        DB::transaction(function () use ($jobCard, $revision) {
            // A revision that moved the sales order link puts it, and the
            // customer that came with it, back as they were.
            $jobCard->update(array_merge(
                ['ordered_qty' => $revision->old_qty],
                $revision->sales_order_changed
                    ? ['sales_order_line_id' => $revision->old_sales_order_line_id, 'party_id' => $revision->old_party_id]
                    : [],
            ));
            $this->repo->delete($revision->id);
        });
    }
}

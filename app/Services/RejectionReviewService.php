<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\JobCardChallanItem;
use App\Models\ProcessLog;
use App\Models\Rejection;
use App\Models\RejectionReason;
use App\Models\RejectionReview;
use App\Repositories\JobCardMovementRepository;
use App\Repositories\ProductionReceiptRepository;
use App\Repositories\RejectionRepository;
use App\Repositories\RejectionReviewRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectionReviewService
{
    public function __construct(
        protected RejectionReviewRepository $repo,
        protected RejectionRepository $rejectionRepo,
        protected JobCardMovementRepository $movementRepo,
        protected ProductionReceiptRepository $productionReceiptRepo
    ) {
    }

    public function getPendingRejections()
    {
        return $this->rejectionRepo->findPending();
    }

    public function getReviewsForRejection(int $rejectionId)
    {
        return $this->repo->findByRejection($rejectionId);
    }

    public function createReview(int $rejectionId, array $data): RejectionReview
    {
        $rejection = Rejection::with('process')->findOrFail($rejectionId);
        $reviewedQty = (float) $data['reviewed_qty'];

        $alreadyReviewed = $this->rejectionRepo->sumReviewedQty($rejection->id);
        $pendingQty = (float) $rejection->rejected_qty - $alreadyReviewed;

        if ($reviewedQty > $pendingQty + 0.001) {
            throw ValidationException::withMessages([
                'reviewed_qty' => "Reviewed quantity exceeds the pending quantity ({$pendingQty}).",
            ]);
        }

        $decision = (int) $data['decision'];
        $payload = [
            'rejection_id' => $rejection->id,
            'reviewed_qty' => $reviewedQty,
            'decision' => $decision,
            'reason_id' => $this->resolveReason($decision, $data),
            'status' => RejectionReview::STATUS_SUBMITTED,
            'reviewed_by' => Auth::id(),
            'remark' => $data['remark'] ?? null,
        ];

        if ($decision === RejectionReview::DECISION_REJECT) {
            $payload = array_merge($payload, $this->resolveRejectFields($rejection, $data));
        } elseif ($decision === RejectionReview::DECISION_REWORK) {
            $payload['rework_process_id'] = $this->resolveReworkProcess($rejection, $data);
        }

        return $this->repo->create($payload);
    }

    public function approve(int $id): RejectionReview
    {
        $review = $this->repo->findById($id);

        if ($review->status !== RejectionReview::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => 'Only a submitted rejection review can be approved.',
            ]);
        }

        return DB::transaction(function () use ($review) {
            $approved = $this->repo->update($review->id, [
                'status' => RejectionReview::STATUS_APPROVED,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $rejection = Rejection::findOrFail($approved->rejection_id);

            if ((int) $approved->decision === RejectionReview::DECISION_REWORK) {
                $jobCard = JobCard::findOrFail($rejection->job_card_id);

                if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
                    throw ValidationException::withMessages([
                        'job_card_id' => 'This job card is completed/closed and can no longer receive rework movements.',
                    ]);
                }

                // Bypasses JobCardMovementService::createMovement()'s ok_qty balance
                // check on purpose: this qty came from rejected_qty, which that check
                // never counts as available, so it would always fail here.
                $this->movementRepo->create([
                    'job_card_id' => $rejection->job_card_id,
                    'from_process_id' => $rejection->process_id,
                    'to_process_id' => $approved->rework_process_id,
                    'rejection_review_id' => $approved->id,
                    'is_rework' => true,
                    'moved_qty' => $approved->reviewed_qty,
                    'moved_at' => now(),
                    'moved_by' => Auth::id(),
                ]);
            }

            // review_status only flips once this rejection's full qty is covered by
            // APPROVED reviews — a merely submitted review must not hide it from the
            // pending-rejections queue.
            if ($this->rejectionRepo->sumApprovedReviewedQty($rejection->id) >= (float) $rejection->rejected_qty - 0.001) {
                $rejection->update(['review_status' => Rejection::STATUS_REVIEWED]);
            }

            // The qty was already fully received into store, but completion was held
            // back by this job card having an unresolved rejection — now that this was
            // the last pending one, it can complete.
            $jobCard = $jobCard ?? JobCard::findOrFail($rejection->job_card_id);

            if ($jobCard->status === JobCard::STATUS_IN_PROGRESS
                && ! $this->rejectionRepo->hasPendingForJobCard($jobCard->id)
                && $this->productionReceiptRepo->sumReceivedForJobCard($jobCard->id) + 0.001 >= (float) $jobCard->ordered_qty) {
                $jobCard->update(['status' => JobCard::STATUS_COMPLETED]);
            }

            return $approved;
        });
    }

    protected function resolveReason(int $decision, array $data): int
    {
        if (empty($data['reason_id'])) {
            throw ValidationException::withMessages([
                'reason_id' => 'reason_id is required.',
            ]);
        }

        $reason = RejectionReason::find($data['reason_id']);

        if (! $reason) {
            throw ValidationException::withMessages([
                'reason_id' => 'The selected reason_id does not exist.',
            ]);
        }

        // RejectionReason::TYPE_REJECT/TYPE_REWORK share the same numeric values as
        // RejectionReview::DECISION_REJECT/DECISION_REWORK by design.
        if ((int) $reason->type !== $decision) {
            $expected = $decision === RejectionReview::DECISION_REJECT ? 'a Reject' : 'a Rework';

            throw ValidationException::withMessages([
                'reason_id' => "The selected reason is not tagged for {$expected} decision.",
            ]);
        }

        return $reason->id;
    }

    protected function resolveRejectFields(Rejection $rejection, array $data): array
    {
        $originType = (int) ($data['origin_type'] ?? 0);

        if (! in_array($originType, [RejectionReview::ORIGIN_INHOUSE, RejectionReview::ORIGIN_OUTSOURCE], true)) {
            throw ValidationException::withMessages([
                'origin_type' => 'origin_type is required (1=Inhouse, 2=Outsource) when decision is Reject.',
            ]);
        }

        if ($originType === RejectionReview::ORIGIN_INHOUSE) {
            if (empty($data['machine_id'])) {
                throw ValidationException::withMessages([
                    'machine_id' => 'machine_id is required when origin_type is Inhouse.',
                ]);
            }

            $machine = ItemMaster::where('id', $data['machine_id'])
                ->where('item_type', ItemMaster::TYPE_MACHINE)
                ->first();

            if (! $machine) {
                throw ValidationException::withMessages([
                    'machine_id' => 'The selected machine_id is not a valid machine.',
                ]);
            }

            return [
                'origin_type' => $originType,
                'machine_id' => $machine->id,
            ];
        }

        // Outsource: prefer the explicit challan_item_id; failing that, auto-fill from
        // the rejection's own process log if that log was itself an outsourced receipt.
        $challanItemId = $data['challan_item_id'] ?? null;

        if (! $challanItemId && $rejection->process_log_id) {
            $log = ProcessLog::find($rejection->process_log_id);

            if ($log && (int) $log->performed_by_type === ProcessLog::TYPE_OUTSOURCED && $log->inbound_challan_item_id) {
                $challanItemId = $log->inbound_challan_item_id;
            }
        }

        if (! $challanItemId) {
            throw ValidationException::withMessages([
                'challan_item_id' => 'challan_item_id is required when origin_type is Outsource (could not be auto-derived from the originating process log).',
            ]);
        }

        $challanItem = JobCardChallanItem::with('challan')->find($challanItemId);

        if (! $challanItem) {
            throw ValidationException::withMessages([
                'challan_item_id' => 'The selected challan_item_id does not exist.',
            ]);
        }

        return [
            'origin_type' => $originType,
            'challan_item_id' => $challanItem->id,
            'vendor_id' => $challanItem->challan->destination_party_id,
        ];
    }

    protected function resolveReworkProcess(Rejection $rejection, array $data): int
    {
        if (empty($data['rework_process_id'])) {
            throw ValidationException::withMessages([
                'rework_process_id' => 'rework_process_id is required when decision is Rework.',
            ]);
        }

        $jobCard = JobCard::with('routes')->findOrFail($rejection->job_card_id);

        $rejectionStep = $jobCard->routes->firstWhere('process_id', $rejection->process_id);
        $targetStep = $jobCard->routes->firstWhere('process_id', $data['rework_process_id']);

        if (! $targetStep) {
            throw ValidationException::withMessages([
                'rework_process_id' => 'This process is not part of the job card route.',
            ]);
        }

        if ($rejectionStep && (int) $targetStep->sequence_no > (int) $rejectionStep->sequence_no) {
            throw ValidationException::withMessages([
                'rework_process_id' => 'Rework can only be sent to the rejection\'s own process or an earlier step in the route, not a later one.',
            ]);
        }

        return (int) $data['rework_process_id'];
    }
}

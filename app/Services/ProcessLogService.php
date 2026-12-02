<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\JobCardChallan;
use App\Models\JobCardChallanItem;
use App\Models\ProcessLog;
use App\Models\RejectionReview;
use App\Repositories\JobCardBomRequirementRepository;
use App\Repositories\JobCardChallanItemRepository;
use App\Repositories\JobCardMovementRepository;
use App\Repositories\ProcessLogRepository;
use App\Repositories\RejectionRepository;
use App\Services\JobCardChallanRequestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessLogService
{
    public function __construct(
        protected ProcessLogRepository $repo,
        protected JobCardBomRequirementRepository $requirementRepo,
        protected RejectionRepository $rejectionRepo,
        protected JobCardChallanItemRepository $challanItemRepo,
        protected JobCardChallanService $challanService,
        protected JobCardChallanRequestService $challanRequestService,
        protected JobCardMovementRepository $movementRepo
    ) {
    }

    public function createLog(int $jobCardId, array $data): ProcessLog
    {
        $jobCard = JobCard::with('routes')->findOrFail($jobCardId);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and can no longer be logged against.',
            ]);
        }

        $routeStep = $jobCard->routes->firstWhere('process_id', $data['process_id']);

        if (! $routeStep) {
            throw ValidationException::withMessages([
                'process_id' => 'This process is not part of the job card route.',
            ]);
        }

        $this->assertPerformer($data);
        $challanItem = $this->assertOutsourcedChallanItem($jobCard, $data);

        // Explicit is_rework (driven by which Regular/Rework row the frontend acted
        // on) takes precedence; citing inbound_rework_review_id also implies it, and
        // an outsourced receipt log inherits it from the challan item it's receiving
        // against — a caller can't accidentally log a rework batch into the regular bucket.
        $isRework = (bool) ($data['is_rework'] ?? false)
            || ! empty($data['inbound_rework_review_id'])
            || (bool) ($challanItem->is_rework ?? false);

        $this->assertQty($jobCard, $data, $isRework);
        $this->assertMaterialIssuedIfFirstStep($jobCard, $routeStep, $data, $isRework);
        $this->assertReworkReviewIfProvided($jobCard, $data);

        return DB::transaction(function () use ($jobCard, $data, $challanItem, $isRework) {
            // Lock the job card row so two concurrent last-step logs can't interleave
            // their production-receipt decision against a stale read.
            $lockedJobCard = JobCard::with('routes')->lockForUpdate()->findOrFail($jobCard->id);

            $log = $this->repo->create(array_merge($data, [
                'job_card_id' => $lockedJobCard->id,
                'is_rework' => $isRework,
                'log_date' => $data['log_date'] ?? now()->toDateString(),
            ]));

            $okQty = (float) ($data['ok_qty'] ?? 0);
            $rejectedQty = (float) ($data['rejected_qty'] ?? 0);

            if ($rejectedQty > 0) {
                $this->rejectionRepo->create([
                    'job_card_id' => $lockedJobCard->id,
                    'process_id' => $data['process_id'],
                    'process_log_id' => $log->id,
                    'rejected_qty' => $rejectedQty,
                ]);
            }

            if ((int) $data['performed_by_type'] === ProcessLog::TYPE_OUTSOURCED && $challanItem) {
                if ($okQty > 0) {
                    $this->challanItemRepo->incrementReceived($challanItem->id, $okQty);
                }

                if ($rejectedQty > 0) {
                    $this->challanItemRepo->incrementRejected($challanItem->id, $rejectedQty);
                }

                $this->challanService->recheckAndAdvanceStatus($challanItem->challan_id);
            }

            // Logging OK qty at the last route step no longer auto-receives it into
            // stock — it just sits as "to_move" until an explicit movement is made
            // out of that step (see JobCardMovementService::createMovement), same as
            // any intermediate step's qty waiting to move to the next process.
            $updates = ['current_process_id' => $data['process_id']];

            if ($lockedJobCard->status === JobCard::STATUS_DRAFT) {
                $updates['status'] = JobCard::STATUS_IN_PROGRESS;
            }

            $lockedJobCard->update($updates);

            return $log;
        });
    }

    /**
     * Create several process log rows in one call — used when a single redo
     * batch at a process needs to close out more than one rework review at
     * once (each review can only be cited by its own log row, see
     * assertReworkReviewIfProvided()), so the caller splits the qty per
     * review and posts them together instead of one request per review.
     *
     * @param  array<int, array>  $entries
     * @return array<int, ProcessLog>
     */
    public function createLogs(int $jobCardId, array $entries): array
    {
        return DB::transaction(function () use ($jobCardId, $entries) {
            $logs = [];

            foreach ($entries as $entry) {
                $logs[] = $this->createLog($jobCardId, $entry);
            }

            return $logs;
        });
    }

    public function getLogById(int $id): ProcessLog
    {
        return $this->repo->findById($id);
    }

    public function deleteLog(int $id): void
    {
        $log = $this->repo->findById($id);
        $jobCard = JobCard::findOrFail($log->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its process logs can no longer be reversed.',
            ]);
        }

        $movedOut = $this->movementRepo->sumMovedQtyFromProcess($jobCard->id, $log->process_id, (bool) $log->is_rework);

        if ($movedOut > 0.001) {
            throw ValidationException::withMessages([
                'process_log_id' => "Cannot delete: {$movedOut} qty already moved out of this process to the next step. Reverse the movement(s) first.",
            ]);
        }

        $okQty = (float) $log->ok_qty;
        $rejectedQty = (float) $log->rejected_qty;

        $challanItem = null;
        if (($okQty > 0 || $rejectedQty > 0) && (int) $log->performed_by_type === ProcessLog::TYPE_OUTSOURCED && $log->inbound_challan_item_id) {
            $challanItem = $this->challanItemRepo->findById($log->inbound_challan_item_id);

            if ($challanItem->challan->status === JobCardChallan::STATUS_CLOSED) {
                throw ValidationException::withMessages([
                    'process_log_id' => 'Cannot delete: the source challan for this log is already closed.',
                ]);
            }
        }

        // Note: the $movedOut check above already covers the last route step too —
        // "received into store" is now just a job_card_movements row with a null
        // to_process_id (see JobCardMovementService::createMovement), so deleting a
        // log whose output has already been received gets blocked the same way as
        // any intermediate step whose output has already moved forward.

        DB::transaction(function () use ($log, $challanItem, $okQty, $rejectedQty) {
            if ($challanItem) {
                if ($okQty > 0) {
                    $this->challanItemRepo->decrementReceived($challanItem->id, $okQty);
                }

                if ($rejectedQty > 0) {
                    $this->challanItemRepo->decrementRejected($challanItem->id, $rejectedQty);
                }

                $this->challanService->revertToOpenIfIncomplete($challanItem->challan_id);
            }

            $rejection = $this->rejectionRepo->findByProcessLog($log->id);

            if ($rejection) {
                $this->rejectionRepo->delete($rejection->id);
            }

            $this->repo->delete($log->id);
        });
    }

    public function getLogsForJobCard(int $jobCardId, int $perPage = 15)
    {
        return $this->repo->findByJobCard($jobCardId, $perPage);
    }

    /**
     * Running totals split by entry type (regular vs rework) across every
     * process log for this job card — the "same sum as regular, kept
     * separate" view, independent of which page of logs is being listed.
     *
     * @return array{regular: float, rework: float}
     */
    public function getEntryTypeSummary(int $jobCardId): array
    {
        return $this->repo->sumQtyByEntryType($jobCardId);
    }

    protected function assertPerformer(array $data): void
    {
        $isInHouse = (int) $data['performed_by_type'] === ProcessLog::TYPE_IN_HOUSE;
        $hasEmployee = ! empty($data['processor_employee_id']);
        $hasParty = ! empty($data['processor_party_id']);

        if ($hasEmployee === $hasParty) {
            throw ValidationException::withMessages([
                'processor_employee_id' => 'Exactly one of processor_employee_id or processor_party_id must be set.',
            ]);
        }

        if ($isInHouse && ! $hasEmployee) {
            throw ValidationException::withMessages([
                'processor_employee_id' => 'An in-house log requires processor_employee_id.',
            ]);
        }

        if (! $isInHouse && ! $hasParty) {
            throw ValidationException::withMessages([
                'processor_party_id' => 'An outsourced log requires processor_party_id.',
            ]);
        }

        // Operator/shift are shop-floor concepts — meaningless for outsourced
        // work done at a vendor's premises, so only in-house logs require them.
        if ($isInHouse && empty($data['operator_id'])) {
            throw ValidationException::withMessages([
                'operator_id' => 'An in-house log requires operator_id.',
            ]);
        }

        if ($isInHouse && empty($data['shift_id'])) {
            throw ValidationException::withMessages([
                'shift_id' => 'An in-house log requires shift_id.',
            ]);
        }
    }

    protected function assertQty(JobCard $jobCard, array $data, bool $isRework): void
    {
        $okQty = (float) ($data['ok_qty'] ?? 0);
        $rejectedQty = (float) ($data['rejected_qty'] ?? 0);
        $bypassedQty = (float) ($data['bypassed_qty'] ?? 0);
        $incoming = $okQty + $rejectedQty + $bypassedQty;

        if ($incoming <= 0) {
            throw ValidationException::withMessages([
                'ok_qty' => 'At least one of ok_qty, rejected_qty, or bypassed_qty must be greater than zero.',
            ]);
        }

        $processId = (int) $data['process_id'];

        // Only count this step's logs in the matching bucket — rework and regular
        // qty are never checked against each other's ceiling.
        $loggedBucket = $this->repo->sumByProcessAndBucket($jobCard->id, $processId)[$isRework ? 'rework' : 'regular'];
        $alreadyLogged = $loggedBucket['ok'] + $loggedBucket['rejected'] + $loggedBucket['bypassed'];

        // A rework redo re-processes qty that already counted toward this process's
        // step total on its first pass, so it isn't checked against the job card's
        // overall ordered_qty — is_rework alone (regardless of which review, if any,
        // it's tagged with) is what marks a log as a redo instead of fresh qty.
        // Instead it's capped against the rework pool actually accepted at this
        // process step (rework has no fixed total of its own). This ceiling applies
        // regardless of performed_by_type — in-house and outsourced rework logs draw
        // from the same pool, so both must be checked against it, not just in-house.
        if ($isRework) {
            $reworkCeiling = $this->movementRepo->sumAcceptedForLoggingByBucket($jobCard->id, $processId)['rework'];

            if ($alreadyLogged + $incoming > $reworkCeiling + 0.001) {
                throw ValidationException::withMessages([
                    'ok_qty' => "Logged rework quantity at this process step cannot exceed the rework qty accepted ({$reworkCeiling}).",
                ]);
            }
        } elseif ($alreadyLogged + $incoming > (float) $jobCard->ordered_qty + 0.001) {
            throw ValidationException::withMessages([
                'ok_qty' => 'Logged quantity at this process step cannot exceed the job card ordered quantity.',
            ]);
        }

        // An in-house log can't claim qty that's currently "spoken for" by
        // outsourcing — whether still pending (not yet dispatched) or already
        // dispatched and not yet received back. The same qty can't be both
        // outsourced and logged in-house; the user must cancel/reduce the
        // outsource request first if they want to do it in-house instead.
        if ((int) $data['performed_by_type'] === ProcessLog::TYPE_IN_HOUSE) {
            $claimedByOutsourcing = $this->challanRequestService->getClaimedBalance($jobCard->id, $processId, $isRework);

            $available = ($isRework ? $reworkCeiling : (float) $jobCard->ordered_qty) - $alreadyLogged - $claimedByOutsourcing;

            if ($incoming > $available + 0.001) {
                throw ValidationException::withMessages([
                    'ok_qty' => "Logged quantity would exceed the balance still available after outstanding/pending outsource requests ({$available}).",
                ]);
            }
        }
    }

    protected function assertMaterialIssuedIfFirstStep(JobCard $jobCard, $routeStep, array $data, bool $isRework): void
    {
        // Rework redo entries reprocess material already issued (and consumed) on the
        // original pass — only a fresh regular entry at the first step needs the
        // material-issued check.
        if ($isRework) {
            return;
        }

        $firstSequenceNo = $jobCard->routes->min('sequence_no');

        if ((int) $routeStep->sequence_no !== (int) $firstSequenceNo) {
            return;
        }

        $requirements = $this->requirementRepo->findByJobCard($jobCard->id);

        if ($requirements->isEmpty()) {
            throw ValidationException::withMessages([
                'material' => 'Material must be issued for this job card before quantity can be logged at the first process step.',
            ]);
        }

        $ordered = (float) $jobCard->ordered_qty;

        if ($ordered <= 0) {
            return;
        }

        // Issued material is a finite pool, consumed proportionally (per the BOM
        // ratio) as qty is logged at the first step. Each log attempt must check
        // that issued-minus-returned stock still covers everything logged so far
        // PLUS the qty being logged right now — otherwise either nothing/not
        // enough was ever issued (pending issue), or a prior log already used up
        // what was issued (needs a fresh issue before logging further).
        $incomingQty = (float) ($data['ok_qty'] ?? 0)
            + (float) ($data['rejected_qty'] ?? 0)
            + (float) ($data['bypassed_qty'] ?? 0);

        // Only regular logs consumed the issued material pool — rework logs at this
        // step reprocess the same physical units already accounted for, so including
        // them here would double-count consumption against the issued balance.
        $alreadyLoggedBucket = $this->repo->sumByProcessAndBucket($jobCard->id, (int) $data['process_id'])['regular'];
        $alreadyLoggedQty = $alreadyLoggedBucket['ok'] + $alreadyLoggedBucket['rejected'] + $alreadyLoggedBucket['bypassed'];

        $shortfalls = $requirements
            ->filter(fn ($r) => (float) $r->required_qty > 0)
            ->map(function ($requirement) use ($ordered, $alreadyLoggedQty, $incomingQty) {
                $ratioPerUnit = (float) $requirement->required_qty / $ordered;
                $available = (float) $requirement->issued_qty - (float) $requirement->returned_qty;
                $neededForLogged = $ratioPerUnit * $alreadyLoggedQty;
                $neededTotal = $ratioPerUnit * ($alreadyLoggedQty + $incomingQty);

                return [
                    'requirement' => $requirement,
                    'short' => $neededTotal > $available + 0.001,
                    'alreadyConsumedAll' => $neededForLogged >= $available - 0.001,
                    'remainingQty' => max(0, ($available - $neededForLogged) / $ratioPerUnit),
                ];
            })
            ->filter(fn ($row) => $row['short']);

        if ($shortfalls->isNotEmpty()) {
            $details = $shortfalls->map(function ($row) {
                $name = $row['requirement']->component->name ?? "item #{$row['requirement']->component_item_id}";

                if ($row['alreadyConsumedAll']) {
                    return "{$name} (issued material already fully consumed by prior logs, issue more)";
                }

                return "{$name} (pending issue, only " . round($row['remainingQty'], 3) . ' more qty can be logged with current issue)';
            })->implode(', ');

            throw ValidationException::withMessages([
                'material' => "Required material issue pending for: {$details}.",
            ]);
        }
    }

    protected function assertOutsourcedChallanItem(JobCard $jobCard, array $data): ?JobCardChallanItem
    {
        if ((int) $data['performed_by_type'] !== ProcessLog::TYPE_OUTSOURCED) {
            return null;
        }

        if (empty($data['inbound_challan_item_id'])) {
            throw ValidationException::withMessages([
                'inbound_challan_item_id' => 'An outsourced log requires inbound_challan_item_id.',
            ]);
        }

        $item = $this->challanItemRepo->findById((int) $data['inbound_challan_item_id']);

        if ((int) $item->job_card_id !== $jobCard->id || (int) $item->process_id !== (int) $data['process_id']) {
            throw ValidationException::withMessages([
                'inbound_challan_item_id' => 'This challan item does not match the job card/process being logged.',
            ]);
        }

        $okQty = (float) ($data['ok_qty'] ?? 0);
        $rejectedQty = (float) ($data['rejected_qty'] ?? 0);
        $available = (float) $item->dispatched_qty - (float) $item->received_qty - (float) $item->rejected_qty;

        if ($okQty + $rejectedQty > $available + 0.001) {
            throw ValidationException::withMessages([
                'ok_qty' => "ok_qty + rejected_qty exceeds the outstanding dispatched balance on this challan item ({$available}).",
            ]);
        }

        return $item;
    }

    protected function assertReworkReviewIfProvided(JobCard $jobCard, array $data): void
    {
        if (empty($data['inbound_rework_review_id'])) {
            return;
        }

        $review = RejectionReview::with('rejection')->find($data['inbound_rework_review_id']);

        if (! $review) {
            throw ValidationException::withMessages([
                'inbound_rework_review_id' => 'The selected inbound_rework_review_id does not exist.',
            ]);
        }

        if ((int) $review->decision !== RejectionReview::DECISION_REWORK || (int) $review->status !== RejectionReview::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'inbound_rework_review_id' => 'This review is not an approved Rework decision.',
            ]);
        }

        if ((int) $review->rejection->job_card_id !== $jobCard->id) {
            throw ValidationException::withMessages([
                'inbound_rework_review_id' => 'This rework review does not belong to this job card.',
            ]);
        }

        // inbound_rework_review_id is accepted purely as an optional classification
        // tag (which review this redo batch traces back to) — it no longer gates a
        // per-review outstanding-balance check or a route-position check. Rework qty
        // is governed by is_rework alone (see assertQty), the same as any other log.
    }
}

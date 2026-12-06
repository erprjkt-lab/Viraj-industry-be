<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\JobCardChallanRequest;
use App\Repositories\JobCardBomRequirementRepository;
use App\Repositories\JobCardChallanItemRepository;
use App\Repositories\JobCardChallanRequestRepository;
use App\Repositories\JobCardMovementRepository;
use App\Repositories\ProcessLogRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class JobCardChallanRequestService
{
    public function __construct(
        protected JobCardChallanRequestRepository $repo,
        protected JobCardChallanItemRepository $itemRepo,
        protected ProcessLogRepository $processLogRepo,
        protected JobCardBomRequirementRepository $requirementRepo,
        protected JobCardMovementRepository $movementRepo
    ) {
    }

    public function create(int $jobCardId, array $data)
    {
        $jobCard = JobCard::with('routes')->findOrFail($jobCardId);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and can no longer be challan requested.',
            ]);
        }

        $routeStep = $jobCard->routes->firstWhere('process_id', $data['process_id']);

        if (! $routeStep) {
            throw ValidationException::withMessages([
                'process_id' => 'This process is not part of the job card route.',
            ]);
        }

        $this->assertMaterialIssuedIfFirstStep($jobCard, $routeStep);

        $processId = (int) $data['process_id'];
        $isRework = (bool) ($data['is_rework'] ?? false);

        // Bucketed by the same regular/rework split as Move/Log, so outsourcing
        // a rework batch can't eat into (or be capped by) the regular balance.
        $logged = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, $processId);
        $loggedAtStep = $isRework ? $logged['rework']['ok'] + $logged['rework']['rejected'] + $logged['rework']['bypassed']
            : $logged['regular']['ok'] + $logged['regular']['rejected'] + $logged['regular']['bypassed'];
        $claimed = $this->getClaimedBalance($jobCard->id, $processId, $isRework);
        // Rework has no fixed total: like ProcessLogService::assertQty(), cap it at the
        // rework qty actually accepted at this process, or the vendor's return can
        // never be logged back in.
        $ceiling = $isRework
            ? $this->movementRepo->sumAcceptedForLoggingByBucket($jobCard->id, $processId)['rework']
            : (float) $jobCard->ordered_qty;
        $available = $ceiling - $loggedAtStep - $claimed;

        if ((float) $data['requested_qty'] > $available + 0.001) {
            $bucketLabel = $isRework ? 'rework' : 'regular';
            throw ValidationException::withMessages([
                'requested_qty' => "Requested quantity exceeds the pending {$bucketLabel} balance at this process ({$available}).",
            ]);
        }

        return $this->repo->create([
            'job_card_id' => $jobCard->id,
            'process_id' => $data['process_id'],
            'is_rework' => $isRework,
            'requested_qty' => $data['requested_qty'],
            'status' => JobCardChallanRequest::STATUS_PENDING,
            'requested_by' => Auth::id(),
            'requested_at' => now(),
        ]);
    }

    protected function assertMaterialIssuedIfFirstStep(JobCard $jobCard, $routeStep): void
    {
        $firstSequenceNo = $jobCard->routes->min('sequence_no');

        if ((int) $routeStep->sequence_no !== (int) $firstSequenceNo) {
            return;
        }

        if (! $this->requirementRepo->hasAnyIssue($jobCard->id)) {
            throw ValidationException::withMessages([
                'material' => 'Material must be issued for this job card before an outsource request can be raised at the first process step.',
            ]);
        }
    }

    public function getRequestsForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    public function getPendingRequests(array $filters = [], int $perPage = 15)
    {
        return $this->repo->findPending($filters, $perPage);
    }

    public function deleteRequest(int $id): void
    {
        $request = $this->repo->findById($id);
        $jobCard = JobCard::findOrFail($request->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its challan requests can no longer be reversed.',
            ]);
        }

        if ((float) $request->dispatched_qty > 0.001 || (float) $request->consumed_qty > 0.001) {
            throw ValidationException::withMessages([
                'challan_request_id' => 'Cannot delete: this request already has dispatched or consumed quantity against it.',
            ]);
        }

        $this->repo->delete($id);
    }

    // Everything currently "spoken for" by outsourcing at this job-card/process
    // that hasn't shown up in process_logs yet: still-pending request balance,
    // plus dispatched-but-not-yet-received-back qty. Used both to cap new
    // requests and to stop an in-house log from double-claiming the same qty.
    public function getClaimedBalance(int $jobCardId, int $processId, bool $isRework): float
    {
        $unconsumed = $this->repo->sumUnconsumedForProcess($jobCardId, $processId, $isRework);
        $receivedBack = $this->itemRepo->sumReceivedForProcess($jobCardId, $processId, $isRework);

        return max($unconsumed - $receivedBack, 0);
    }
}

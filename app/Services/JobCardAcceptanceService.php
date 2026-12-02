<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\JobCardMovement;
use App\Repositories\JobCardAcceptanceRepository;
use App\Repositories\JobCardChallanRequestRepository;
use App\Repositories\JobCardMovementRepository;
use App\Repositories\ProcessLogRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class JobCardAcceptanceService
{
    public function __construct(
        protected JobCardAcceptanceRepository $repo,
        protected JobCardMovementRepository $movementRepo,
        protected ProcessLogRepository $processLogRepo,
        protected JobCardChallanRequestRepository $challanRequestRepo
    ) {
    }

    public function accept(int $movementId, array $data)
    {
        $movement = JobCardMovement::findOrFail($movementId);

        $acceptedQty = (float) $data['accepted_qty'];
        $shortQty = (float) ($data['short_qty'] ?? 0);
        $isRework = (bool) $movement->is_rework;

        // Bucketed by the movement's own is_rework flag, so regular and rework
        // qty moved between the same from/to process pair never share a pool —
        // this flag is what the frontend's Regular/Rework rows are driven by.
        $totalMoved = $this->movementRepo->sumMovedQtyForPair(
            $movement->job_card_id,
            $movement->from_process_id,
            $movement->to_process_id,
            $isRework
        );
        $totalAccepted = $this->repo->sumAcceptedForPair(
            $movement->job_card_id,
            $movement->from_process_id,
            $movement->to_process_id,
            $isRework
        );
        $available = $totalMoved - $totalAccepted;

        if ($acceptedQty + $shortQty > $available + 0.001) {
            $bucketLabel = $isRework ? 'rework' : 'regular';
            throw ValidationException::withMessages([
                'accepted_qty' => "Accepted + short quantity exceeds the outstanding {$bucketLabel} moved balance ({$available}) between these processes.",
            ]);
        }

        return $this->repo->create([
            'movement_id' => $movement->id,
            'is_rework' => $isRework,
            'accepted_qty' => $acceptedQty,
            'short_qty' => $shortQty,
            'accepted_at' => $data['accepted_at'] ?? now(),
            'accepted_by' => Auth::id(),
        ]);
    }

    public function deleteAcceptance(int $id): void
    {
        $acceptance = $this->repo->findById($id);
        $movement = $acceptance->movement;
        $jobCard = JobCard::findOrFail($movement->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its acceptances can no longer be reversed.',
            ]);
        }

        // Only the movement's own bucket matters here — a regular acceptance must
        // not be blocked by rework qty logged at the same process (and vice versa),
        // since those logs don't depend on this acceptance at all.
        $bucket = (bool) $movement->is_rework ? 'rework' : 'regular';
        $loggedBucket = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, $movement->to_process_id)[$bucket];
        $logged = $loggedBucket['ok'] + $loggedBucket['rejected'] + $loggedBucket['bypassed'];

        if ($logged > 0.001) {
            throw ValidationException::withMessages([
                'acceptance_id' => "Cannot delete: {$logged} qty already logged at this process. Reverse the process log(s) first.",
            ]);
        }

        if ($this->challanRequestRepo->existsForJobCardProcess($jobCard->id, $movement->to_process_id)) {
            throw ValidationException::withMessages([
                'acceptance_id' => 'Cannot delete: a challan request has already been raised at this process. Delete the challan request first.',
            ]);
        }

        $this->repo->delete($id);
    }
}

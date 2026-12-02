<?php

namespace App\Services;

use App\Models\JobCard;
use App\Repositories\JobCardQtyRevisionRepository;
use App\Repositories\ProcessLogRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobCardQtyRevisionService
{
    public function __construct(
        protected JobCardQtyRevisionRepository $repo,
        protected ProcessLogRepository $processLogRepo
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

        return DB::transaction(function () use ($jobCard, $data) {
            $revision = $this->repo->create([
                'job_card_id' => $jobCard->id,
                'old_qty' => $jobCard->ordered_qty,
                'new_qty' => $data['new_qty'],
                'reason' => $data['reason'],
                'revised_by' => Auth::id(),
                'revised_at' => now(),
            ]);

            $jobCard->update([
                'ordered_qty' => $data['new_qty'],
                'updated_by' => Auth::id(),
            ]);

            return $revision;
        });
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
            $jobCard->update(['ordered_qty' => $revision->old_qty]);
            $this->repo->delete($revision->id);
        });
    }
}

<?php

namespace App\Services;

use App\Models\CuttingJob;
use App\Models\CuttingLog;
use App\Models\JobCard;
use App\Repositories\CuttingJobRepository;
use App\Repositories\CuttingLogRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CuttingLogService
{
    public function __construct(
        protected CuttingLogRepository $repo,
        protected CuttingJobRepository $jobRepo
    ) {
    }

    public function addLog(int $cuttingJobId, array $data): CuttingLog
    {
        $job = $this->jobRepo->findById($cuttingJobId);

        if ($job->status === CuttingJob::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'cutting_job_id' => 'This cutting job is completed and can no longer be logged against.',
            ]);
        }

        $qtyCut = (float) $data['qty_cut'];

        if ((float) $job->cut_qty + $qtyCut > (float) $job->issued_qty + 0.001) {
            throw ValidationException::withMessages([
                'qty_cut' => 'Cumulative cut quantity cannot exceed the issued quantity.',
            ]);
        }

        return DB::transaction(function () use ($job, $data, $qtyCut) {
            $log = $this->repo->create([
                'cutting_job_id' => $job->id,
                'log_date' => $data['log_date'] ?? now()->toDateString(),
                'qty_cut' => $qtyCut,
                'operator_id' => $data['operator_id'],
            ]);

            $this->jobRepo->incrementCutQty($job->id, $qtyCut);

            if ($job->status === CuttingJob::STATUS_PENDING) {
                $this->jobRepo->update($job->id, ['status' => CuttingJob::STATUS_IN_PROGRESS]);
            }

            return $log;
        });
    }

    public function getForCuttingJob(int $cuttingJobId)
    {
        return $this->repo->findByCuttingJob($cuttingJobId);
    }

    public function deleteLog(int $id): void
    {
        $log = $this->repo->findById($id);
        $job = $this->jobRepo->findById($log->cutting_job_id);
        $jobCard = JobCard::findOrFail($job->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its cutting logs can no longer be reversed.',
            ]);
        }

        if ($job->status === CuttingJob::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'cutting_job_id' => 'This cutting job is completed and its logs can no longer be reversed.',
            ]);
        }

        DB::transaction(function () use ($log, $job) {
            $this->jobRepo->decrementCutQty($job->id, (float) $log->qty_cut);

            $remainingCutQty = (float) $job->cut_qty - (float) $log->qty_cut;

            if ($remainingCutQty <= 0.001 && $job->status === CuttingJob::STATUS_IN_PROGRESS) {
                $this->jobRepo->update($job->id, ['status' => CuttingJob::STATUS_PENDING]);
            }

            $this->repo->delete($log->id);
        });
    }
}

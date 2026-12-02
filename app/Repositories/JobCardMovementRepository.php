<?php

namespace App\Repositories;

use App\Models\JobCardMovement;

class JobCardMovementRepository
{
    protected $model;

    const EAGER_LOADS = ['fromProcess', 'toProcess', 'movedByEmployee', 'acceptances'];

    public function __construct(JobCardMovement $model)
    {
        $this->model = $model;
    }

    public function create(array $data): JobCardMovement
    {
        $movement = $this->model->create($data);

        return $movement->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): JobCardMovement
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->get();
    }

    public function sumMovedQtyFromProcess(int $jobCardId, int $fromProcessId, bool $isRework): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('from_process_id', $fromProcessId)
            ->where('is_rework', $isRework)
            // Exclude the auto-generated "send rejected qty out for rework" movement
            // (created on review approval, tagged with rejection_review_id) — it draws
            // down the rejected pool, not the OK-produced qty this balance tracks. Once
            // reworked qty is re-logged OK at this same process, it must still be free
            // to move forward instead of colliding with that earlier dispatch.
            ->whereNull('rejection_review_id')
            ->selectRaw('COALESCE(SUM(moved_qty), 0) as total')
            ->value('total');
    }

    public function sumMovedQtyForPair(int $jobCardId, int $fromProcessId, int $toProcessId, bool $isRework): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('from_process_id', $fromProcessId)
            ->where('to_process_id', $toProcessId)
            ->where('is_rework', $isRework)
            ->selectRaw('COALESCE(SUM(moved_qty), 0) as total')
            ->value('total');
    }

    /**
     * Qty moved IN to a process, split into regular vs rework via the
     * `is_rework` column — always both keys, 0.0 when absent.
     *
     * @return array{regular: float, rework: float}
     */
    public function sumInByBucket(int $jobCardId, int $toProcessId): array
    {
        return $this->bucketedSums(
            $this->model->where('job_card_id', $jobCardId)
                ->where('to_process_id', $toProcessId)
                // A same-process rework send-back (rework_process_id == the rejecting
                // process itself) creates a movement with from_process_id == to_process_id.
                // That batch never actually left this process, so it must not be counted
                // as new incoming qty on top of what already arrived here — only exclude
                // the self-referencing case; a genuine return from a later process still
                // counts as "in" here.
                ->where(function ($q) {
                    $q->whereNull('rejection_review_id')
                        ->orWhereColumn('from_process_id', '!=', 'to_process_id');
                }),
            'moved_qty'
        );
    }

    /**
     * Qty moved OUT of a process, same regular/rework split as sumInByBucket().
     * Forward-continuation movements now carry `is_rework` forward explicitly
     * (set by the caller), so this is no longer always 'regular'. Excludes the
     * auto-generated "send rejected qty out for rework" movement (tagged with
     * rejection_review_id) — see sumMovedQtyFromProcess for why.
     *
     * @return array{regular: float, rework: float}
     */
    public function sumOutByBucket(int $jobCardId, int $fromProcessId): array
    {
        return $this->bucketedSums(
            $this->model->where('job_card_id', $jobCardId)
                ->where('from_process_id', $fromProcessId)
                ->whereNull('rejection_review_id'),
            'moved_qty'
        );
    }

    /**
     * Accepted (+short) qty against movements INTO a process, split the same way.
     * Used for "unaccepted" (in - accepted): a short-recorded qty has still been
     * actioned (accepted, just reported missing), so it counts here even though
     * it's excluded from sumAcceptedQtyByBucket() below.
     *
     * @return array{regular: float, rework: float}
     */
    public function sumAcceptedByBucket(int $jobCardId, int $toProcessId): array
    {
        return $this->acceptedBucketQuery($jobCardId, $toProcessId)
            ->selectRaw('job_card_acceptances.is_rework as is_rework, COALESCE(SUM(job_card_acceptances.accepted_qty + job_card_acceptances.short_qty), 0) as total')
            ->groupBy('is_rework')
            ->get()
            ->pipe(fn ($rows) => $this->mapBucketRows($rows));
    }

    /**
     * Accepted qty only (short_qty excluded) — used for "pending" (accepted -
     * logged): a short unit never physically arrived, so it's not sitting in
     * the queue waiting to be processed and must not inflate pending.
     *
     * @return array{regular: float, rework: float}
     */
    public function sumAcceptedQtyByBucket(int $jobCardId, int $toProcessId): array
    {
        return $this->acceptedBucketQuery($jobCardId, $toProcessId)
            ->selectRaw('job_card_acceptances.is_rework as is_rework, COALESCE(SUM(job_card_acceptances.accepted_qty), 0) as total')
            ->groupBy('is_rework')
            ->get()
            ->pipe(fn ($rows) => $this->mapBucketRows($rows));
    }

    protected function acceptedBucketQuery(int $jobCardId, int $toProcessId)
    {
        return $this->model
            ->join('job_card_acceptances', 'job_card_acceptances.movement_id', '=', 'job_card_movements.id')
            ->where('job_card_movements.job_card_id', $jobCardId)
            ->where('job_card_movements.to_process_id', $toProcessId)
            ->whereNull('job_card_acceptances.deleted_at')
            // Mirror sumInByBucket(): a self-loop rework return (from == to process)
            // must not be counted as accepted "in" qty here either, or it would
            // inflate accepted above what sumInByBucket now reports as in, making
            // pending (accepted - logged) swing negative/incorrect for that bucket.
            ->where(function ($q) {
                $q->whereNull('job_card_movements.rejection_review_id')
                    ->orWhereColumn('job_card_movements.from_process_id', '!=', 'job_card_movements.to_process_id');
            });
    }

    /**
     * Total rework qty ever accepted at this process and available to be logged
     * against — unlike acceptedBucketQuery()/sumAcceptedQtyByBucket(), this does
     * NOT exclude the self-loop case (rejection reworked back into the very
     * process it was rejected at). That exclusion exists so the "in" tally
     * doesn't double-count qty that never left the process, but the qty is
     * still a real JobCardAcceptance row that must count toward how much can
     * be logged here — otherwise a self-targeted rework acceptance is
     * accepted but can never actually be worked on.
     */
    public function sumAcceptedForLoggingByBucket(int $jobCardId, int $toProcessId): array
    {
        return $this->model
            ->join('job_card_acceptances', 'job_card_acceptances.movement_id', '=', 'job_card_movements.id')
            ->where('job_card_movements.job_card_id', $jobCardId)
            ->where('job_card_movements.to_process_id', $toProcessId)
            ->whereNull('job_card_acceptances.deleted_at')
            ->selectRaw('job_card_acceptances.is_rework as is_rework, COALESCE(SUM(job_card_acceptances.accepted_qty), 0) as total')
            ->groupBy('is_rework')
            ->get()
            ->pipe(fn ($rows) => $this->mapBucketRows($rows));
    }

    protected function bucketedSums($query, string $sumColumn): array
    {
        $rows = $query
            ->selectRaw("is_rework, COALESCE(SUM({$sumColumn}), 0) as total")
            ->groupBy('is_rework')
            ->get();

        return $this->mapBucketRows($rows);
    }

    protected function mapBucketRows($rows): array
    {
        $result = ['regular' => 0.0, 'rework' => 0.0];

        foreach ($rows as $row) {
            $result[$row->is_rework ? 'rework' : 'regular'] = (float) $row->total;
        }

        return $result;
    }
}

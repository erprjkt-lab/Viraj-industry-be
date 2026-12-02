<?php

namespace App\Repositories;

use App\Models\ProcessLog;

class ProcessLogRepository
{
    protected $model;

    const EAGER_LOADS = ['process', 'previousProcess', 'processorEmployee', 'processorParty', 'operator', 'shift', 'inboundChallanItem.challan'];

    public function __construct(ProcessLog $model)
    {
        $this->model = $model;
    }

    public function create(array $data): ProcessLog
    {
        $log = $this->model->create($data);

        return $log->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): ProcessLog
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByJobCard(int $jobCardId, int $perPage = 15)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->paginate($perPage);
    }

    public function sumQtyForStep(int $jobCardId, int $processId): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->selectRaw('COALESCE(SUM(ok_qty + rejected_qty + bypassed_qty), 0) as total')
            ->value('total');
    }

    public function sumOkQtyForProcess(int $jobCardId, int $processId): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->selectRaw('COALESCE(SUM(ok_qty), 0) as total')
            ->value('total');
    }

    public function sumOkAndRejectedForProcess(int $jobCardId, int $processId): float
    {
        return (float) $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->selectRaw('COALESCE(SUM(ok_qty + rejected_qty), 0) as total')
            ->value('total');
    }

    public function existsForJobCard(int $jobCardId): bool
    {
        return $this->model->where('job_card_id', $jobCardId)->exists();
    }

    public function sumQtyForReworkReview(int $reviewId): float
    {
        return (float) $this->model
            ->where('inbound_rework_review_id', $reviewId)
            ->selectRaw('COALESCE(SUM(ok_qty + rejected_qty + bypassed_qty), 0) as total')
            ->value('total');
    }

    /**
     * Running totals split by entry type across the whole job card — every log
     * citing a rework review (at the redo step or any later step) counts toward
     * 'rework', everything else toward 'regular'. Same ok+rejected+bypassed sum
     * shape as sumQtyForStep(), just grouped by type instead of by process.
     *
     * @return array{regular: float, rework: float}
     */
    public function sumQtyByEntryType(int $jobCardId): array
    {
        $rows = $this->model
            ->where('job_card_id', $jobCardId)
            ->selectRaw('is_rework, COALESCE(SUM(ok_qty + rejected_qty + bypassed_qty), 0) as total')
            ->groupBy('is_rework')
            ->get();

        $result = ['regular' => 0.0, 'rework' => 0.0];

        foreach ($rows as $row) {
            $result[$row->is_rework ? 'rework' : 'regular'] = (float) $row->total;
        }

        return $result;
    }

    /**
     * OK/rejected/bypassed totals logged at a process, split into regular
     * (inbound_rework_review_id null) vs rework (set) — always both keys.
     *
     * @return array{regular: array{ok: float, rejected: float, bypassed: float}, rework: array{ok: float, rejected: float, bypassed: float}}
     */
    public function sumByProcessAndBucket(int $jobCardId, int $processId): array
    {
        $rows = $this->model
            ->where('job_card_id', $jobCardId)
            ->where('process_id', $processId)
            ->selectRaw('is_rework, COALESCE(SUM(ok_qty), 0) as ok, COALESCE(SUM(rejected_qty), 0) as rejected, COALESCE(SUM(bypassed_qty), 0) as bypassed')
            ->groupBy('is_rework')
            ->get();

        $result = [
            'regular' => ['ok' => 0.0, 'rejected' => 0.0, 'bypassed' => 0.0],
            'rework' => ['ok' => 0.0, 'rejected' => 0.0, 'bypassed' => 0.0],
        ];

        foreach ($rows as $row) {
            $bucket = $row->is_rework ? 'rework' : 'regular';
            $result[$bucket] = [
                'ok' => (float) $row->ok,
                'rejected' => (float) $row->rejected,
                'bypassed' => (float) $row->bypassed,
            ];
        }

        return $result;
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

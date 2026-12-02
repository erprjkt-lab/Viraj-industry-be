<?php

namespace App\Services;

use App\Models\CuttingJob;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\StockMovement;
use App\Repositories\CuttingJobRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CuttingJobService
{
    public function __construct(
        protected CuttingJobRepository $repo,
        protected StockService $stockService
    ) {
    }

    public function create(int $jobCardId, array $data): CuttingJob
    {
        $jobCard = JobCard::findOrFail($jobCardId);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and can no longer start a cutting job.',
            ]);
        }

        $item = ItemMaster::findOrFail($data['raw_item_id']);
        $batchNo = $item->batch_tracking ? $this->requireField($data, 'batch_no') : 'GENERAL';
        $heatNo = $item->heat_tracking ? $this->requireField($data, 'heat_no') : 'NA';

        return DB::transaction(function () use ($jobCard, $item, $data, $batchNo, $heatNo) {
            $job = $this->repo->create([
                'job_card_id' => $jobCard->id,
                'raw_item_id' => $item->id,
                'store_location_id' => $data['store_location_id'],
                'issued_qty' => $data['issued_qty'],
                'status' => CuttingJob::STATUS_PENDING,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $movement = $this->stockService->stockOut([
                'item_id' => $item->id,
                'location_id' => $data['store_location_id'],
                'batch_no' => $batchNo,
                'heat_no' => $heatNo,
                'qty' => $data['issued_qty'],
                'transaction_type' => StockMovement::TYPE_PRODUCTION_ISSUE,
                'trans_id' => $jobCard->id,
                'trans_item_id' => $job->id,
            ]);

            return $this->repo->update($job->id, ['stock_movement_id' => $movement->id]);
        });
    }

    public function complete(int $cuttingJobId, array $data): CuttingJob
    {
        $job = $this->repo->findById($cuttingJobId);

        if ($job->status === CuttingJob::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'status' => 'This cutting job has already been completed.',
            ]);
        }

        $endPieceQty = (float) ($data['end_piece_qty'] ?? 0);
        $returnedQty = (float) ($data['returned_qty'] ?? 0);
        $accountedFor = (float) $job->cut_qty + $endPieceQty + $returnedQty;

        if ($accountedFor > (float) $job->issued_qty + 0.001) {
            throw ValidationException::withMessages([
                'end_piece_qty' => 'Cut + end-piece + returned quantity cannot exceed the issued quantity.',
            ]);
        }

        $item = $job->rawItem;
        $batchNo = $item->batch_tracking ? $this->requireField($data, 'batch_no') : 'GENERAL';
        $heatNo = $item->heat_tracking ? $this->requireField($data, 'heat_no') : 'NA';
        $returnTotal = $endPieceQty + $returnedQty;

        return DB::transaction(function () use ($job, $item, $data, $batchNo, $heatNo, $endPieceQty, $returnedQty, $returnTotal) {
            $updates = [
                'end_piece_qty' => $endPieceQty,
                'returned_qty' => $returnedQty,
                'status' => CuttingJob::STATUS_COMPLETED,
                'updated_by' => Auth::id(),
            ];

            if ($returnTotal > 0) {
                $movement = $this->stockService->stockIn([
                    'item_id' => $item->id,
                    'location_id' => $job->store_location_id,
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'qty' => $returnTotal,
                    'transaction_type' => StockMovement::TYPE_PRODUCTION_RETURN,
                    'trans_id' => $job->job_card_id,
                    'trans_item_id' => $job->id,
                ]);

                $updates['return_stock_movement_id'] = $movement->id;
            }

            return $this->repo->update($job->id, $updates);
        });
    }

    public function getById(int $id): CuttingJob
    {
        return $this->repo->findById($id);
    }

    public function deleteJob(int $id): void
    {
        $job = $this->repo->findById($id);
        $jobCard = JobCard::findOrFail($job->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its cutting jobs can no longer be reversed.',
            ]);
        }

        if ($job->status !== CuttingJob::STATUS_PENDING || (float) $job->cut_qty > 0) {
            throw ValidationException::withMessages([
                'cutting_job_id' => 'Only a pending cutting job with no logs against it can be deleted.',
            ]);
        }

        DB::transaction(function () use ($job) {
            if ($job->stock_movement_id) {
                $this->stockService->reverse($job->stock_movement_id);
            }

            $this->repo->delete($job->id);
        });
    }

    public function uncomplete(int $id): CuttingJob
    {
        $job = $this->repo->findById($id);
        $jobCard = JobCard::findOrFail($job->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its cutting jobs can no longer be reversed.',
            ]);
        }

        if ($job->status !== CuttingJob::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'status' => 'Only a completed cutting job can be reverted.',
            ]);
        }

        return DB::transaction(function () use ($job) {
            if ($job->return_stock_movement_id) {
                $movement = StockMovement::findOrFail($job->return_stock_movement_id);
                $balance = (float) $this->stockService->getBalance(
                    $movement->item_id,
                    $movement->location_id,
                    $movement->batch_no,
                    $movement->heat_no,
                    $movement->serial_no
                );

                if ($balance + 0.001 < (float) $movement->quantity) {
                    throw ValidationException::withMessages([
                        'status' => "Cannot revert: only {$balance} of the {$movement->quantity} returned qty is still in stock (rest already consumed elsewhere).",
                    ]);
                }

                $this->stockService->reverse($movement->id);
            }

            return $this->repo->update($job->id, [
                'end_piece_qty' => 0,
                'returned_qty' => 0,
                'return_stock_movement_id' => null,
                'status' => (float) $job->cut_qty > 0 ? CuttingJob::STATUS_IN_PROGRESS : CuttingJob::STATUS_PENDING,
            ]);
        });
    }

    public function getForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    protected function requireField(array $data, string $field): string
    {
        if (empty($data[$field])) {
            throw ValidationException::withMessages([
                $field => "The {$field} field is required for this item's tracking configuration.",
            ]);
        }

        return $data[$field];
    }
}

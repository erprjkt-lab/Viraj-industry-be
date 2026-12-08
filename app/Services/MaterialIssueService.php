<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\JobCardBomRequirement;
use App\Models\StockMovement;
use App\Repositories\JobCardBomRequirementRepository;
use App\Repositories\MaterialIssueRepository;
use App\Repositories\ProcessLogRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialIssueService
{
    public function __construct(
        protected MaterialIssueRepository $issueRepo,
        protected JobCardBomRequirementRepository $requirementRepo,
        protected StockService $stockService,
        protected ProcessLogRepository $processLogRepo
    ) {
    }

    public function issue(int $jobCardId, array $data)
    {
        $jobCard = JobCard::findOrFail($jobCardId);
        $item = ItemMaster::findOrFail($data['component_item_id']);

        return DB::transaction(function () use ($jobCard, $item, $data) {
            $requirement = $this->requirementRepo->findOrCreateForComponent(
                $jobCard,
                $item->id,
                $data['process_id'] ?? null
            );

            $issues = collect();

            foreach ($data['batches'] as $line) {
                $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no') : 'GENERAL';
                $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no') : 'NA';
                $serialNo = $item->serial_tracking ? $this->requireField($line, 'serial_no') : 'NA';
                $qty = (float) $line['issued_qty'];

                $issue = $this->issueRepo->create([
                    'job_card_bom_requirement_id' => $requirement->id,
                    'store_location_id' => $line['store_location_id'],
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'serial_no' => $serialNo,
                    'issued_qty' => $qty,
                    'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                    'issued_by' => Auth::id(),
                ]);

                // Validated per batch — StockService throws if this specific
                // item/location/batch/heat combination doesn't have enough qty.
                $movement = $this->stockService->stockOut([
                    'item_id' => $item->id,
                    'location_id' => $line['store_location_id'],
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'serial_no' => $serialNo,
                    'qty' => $qty,
                    'transaction_type' => StockMovement::TYPE_PRODUCTION_ISSUE,
                    'trans_id' => $jobCard->id,
                    'trans_item_id' => $issue->id,
                ]);

                $issue->update(['stock_movement_id' => $movement->id]);
                $this->requirementRepo->incrementIssued($requirement->id, $qty);

                $issues->push($issue->fresh(MaterialIssueRepository::EAGER_LOADS));
            }

            return $issues;
        });
    }

    public function getBomRequirements(int $jobCardId)
    {
        return $this->requirementRepo->findByJobCard($jobCardId);
    }

    /**
     * Per-component material summary: required / issued / returned (as
     * tracked on the requirement row) alongside used_qty, derived from
     * actual production at the job card's first process step — material
     * consumed for rejected pieces counts the same as material consumed
     * for good pieces, so both ok_qty and rejected_qty feed produced_qty.
     */
    public function getMaterialSummary(int $jobCardId): array
    {
        $jobCard = JobCard::with('routes')->findOrFail($jobCardId);
        $requirements = $this->requirementRepo->findByJobCard($jobCardId);
        $producedQty = $this->getProducedQtyAtFirstProcess($jobCard);

        return $requirements->map(function (JobCardBomRequirement $requirement) use ($jobCard, $producedQty) {
            $requiredQty = (float) $requirement->required_qty;
            $issuedQty = (float) $requirement->issued_qty;
            $returnedQty = (float) $requirement->returned_qty;
            $usedQty = $this->calculateUsedQty($requirement, $jobCard, $producedQty);
            $pendingUsedQty = $issuedQty - ($usedQty + $returnedQty);

            return [
                'component_item_id' => $requirement->component_item_id,
                'component_name' => $requirement->component?->item_name,
                'component_code' => $requirement->component?->item_code,
                'required_qty' => $requiredQty,
                'issued_qty' => $issuedQty,
                'used_qty' => round($usedQty, 3),
                'returned_qty' => $returnedQty,
                'pending_used_qty' => round($pendingUsedQty, 3),
            ];
        })->values()->all();
    }

    /**
     * Outstanding issued qty for a single requirement that has not yet been
     * consumed in production nor already returned — the ceiling a new
     * material return may not exceed. Shared with MaterialReturnService so
     * the same used_qty derivation backs both the summary report and the
     * return validation.
     */
    public function getPendingUsedQty(JobCardBomRequirement $requirement): float
    {
        $jobCard = JobCard::with('routes')->findOrFail($requirement->job_card_id);
        $producedQty = $this->getProducedQtyAtFirstProcess($jobCard);
        $usedQty = $this->calculateUsedQty($requirement, $jobCard, $producedQty);

        return (float) $requirement->issued_qty - ($usedQty + (float) $requirement->returned_qty);
    }

    protected function getProducedQtyAtFirstProcess(JobCard $jobCard): float
    {
        $firstProcessId = $jobCard->routes->sortBy('sequence_no')->first()?->process_id;

        if (! $firstProcessId) {
            return 0.0;
        }

        // Only the regular bucket consumes issued material — a rework redo at the
        // first step reprocesses the same physical units already counted on their
        // first (regular) pass, so including it again would double-count usage.
        $regular = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, $firstProcessId)['regular'];

        return $regular['ok'] + $regular['rejected'];
    }

    protected function calculateUsedQty(JobCardBomRequirement $requirement, JobCard $jobCard, float $producedQty): float
    {
        $qtyPerUnit = (float) $jobCard->ordered_qty > 0
            ? (float) $requirement->required_qty / (float) $jobCard->ordered_qty
            : 0.0;

        return round($qtyPerUnit * $producedQty, 3);
    }

    public function getMaterialIssues(int $jobCardId)
    {
        return $this->issueRepo->findByJobCard($jobCardId);
    }

    public function deleteIssue(int $id): void
    {
        $issue = $this->issueRepo->findById($id);
        $requirement = $issue->requirement;
        $jobCard = JobCard::findOrFail($requirement->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its material issues can no longer be reversed.',
            ]);
        }

        if ((float) $requirement->returned_qty > 0.001) {
            throw ValidationException::withMessages([
                'material_issue_id' => 'Cannot delete: material for this component has already been returned. Reverse the return first.',
            ]);
        }

        if ($this->processLogRepo->existsForJobCard($jobCard->id)) {
            throw ValidationException::withMessages([
                'material_issue_id' => 'Cannot delete: production has already been logged on this job card.',
            ]);
        }

        DB::transaction(function () use ($issue, $requirement) {
            if ($issue->stock_movement_id) {
                $this->stockService->reverse($issue->stock_movement_id);
            }

            $this->requirementRepo->incrementIssued($requirement->id, -1 * (float) $issue->issued_qty);
            $this->issueRepo->delete($issue->id);
        });
    }

    protected function requireField(array $data, string $field): string
    {
        if (empty($data[$field])) {
            throw ValidationException::withMessages([
                $field => "The {$field} field is required for this component's tracking configuration.",
            ]);
        }

        return $data[$field];
    }
}

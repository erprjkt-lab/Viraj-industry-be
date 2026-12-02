<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\StockMovement;
use App\Repositories\JobCardBomRequirementRepository;
use App\Repositories\MaterialIssueRepository;
use App\Repositories\MaterialReturnRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialReturnService
{
    public function __construct(
        protected MaterialReturnRepository $returnRepo,
        protected JobCardBomRequirementRepository $requirementRepo,
        protected MaterialIssueRepository $issueRepo,
        protected MaterialIssueService $materialIssueService,
        protected StockService $stockService
    ) {
    }

    public function returnMaterial(int $jobCardId, array $data)
    {
        $requirement = $this->requirementRepo->findForComponent($jobCardId, (int) $data['component_item_id']);

        if (! $requirement) {
            throw ValidationException::withMessages([
                'component_item_id' => 'No material has been issued for this component on this job card.',
            ]);
        }

        $item = ItemMaster::findOrFail($data['component_item_id']);
        $batchNo = $item->batch_tracking ? $this->requireField($data, 'batch_no') : 'GENERAL';
        $heatNo = $item->heat_tracking ? $this->requireField($data, 'heat_no') : 'NA';
        $returnQty = (float) $data['returned_qty'];

        // Cap 1: this batch/heat can't give back more than was issued against it, net of prior returns.
        $batchOutstanding = $this->issueRepo->sumIssuedForBatch($requirement->id, $batchNo, $heatNo)
            - $this->returnRepo->sumReturnedForBatch($requirement->id, $batchNo, $heatNo);

        if ($returnQty > $batchOutstanding + 0.001) {
            throw ValidationException::withMessages([
                'returned_qty' => "Returned quantity cannot exceed the outstanding issued quantity for batch {$batchNo}/{$heatNo} ({$batchOutstanding}).",
            ]);
        }

        // Cap 2: can't return material already consumed in production, even if some other batch still has balance.
        $pendingUsedQty = $this->materialIssueService->getPendingUsedQty($requirement);

        if ($returnQty > $pendingUsedQty + 0.001) {
            throw ValidationException::withMessages([
                'returned_qty' => "Returned quantity cannot exceed the pending (not-yet-used) issued quantity for this component ({$pendingUsedQty}).",
            ]);
        }

        return DB::transaction(function () use ($requirement, $item, $data, $batchNo, $heatNo) {
            $return = $this->returnRepo->create([
                'job_card_bom_requirement_id' => $requirement->id,
                'store_location_id' => $data['store_location_id'],
                'batch_no' => $batchNo,
                'heat_no' => $heatNo,
                'returned_qty' => $data['returned_qty'],
                'return_date' => $data['return_date'] ?? now()->toDateString(),
                'returned_by' => Auth::id(),
            ]);

            $movement = $this->stockService->stockIn([
                'item_id' => $item->id,
                'location_id' => $data['store_location_id'],
                'batch_no' => $batchNo,
                'heat_no' => $heatNo,
                'qty' => $data['returned_qty'],
                'transaction_type' => StockMovement::TYPE_PRODUCTION_RETURN,
                'trans_id' => $requirement->job_card_id,
                'trans_item_id' => $return->id,
            ]);

            $return->update(['stock_movement_id' => $movement->id]);
            $this->requirementRepo->incrementReturned($requirement->id, (float) $data['returned_qty']);

            return $return->fresh(MaterialReturnRepository::EAGER_LOADS);
        });
    }

    public function getReturnsForJobCard(int $jobCardId)
    {
        return $this->returnRepo->findByJobCard($jobCardId);
    }

    public function deleteReturn(int $id): void
    {
        $return = $this->returnRepo->findById($id);
        $jobCard = JobCard::findOrFail($return->requirement->job_card_id);

        if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages([
                'job_card_id' => 'This job card is completed/closed and its material returns can no longer be reversed.',
            ]);
        }

        if ($return->stock_movement_id) {
            $movement = StockMovement::findOrFail($return->stock_movement_id);
            $balance = (float) $this->stockService->getBalance(
                $movement->item_id,
                $movement->location_id,
                $movement->batch_no,
                $movement->heat_no,
                $movement->serial_no
            );

            if ($balance + 0.001 < (float) $movement->quantity) {
                throw ValidationException::withMessages([
                    'material_return_id' => "Cannot delete: only {$balance} of the {$movement->quantity} returned qty is still in stock (rest already consumed elsewhere).",
                ]);
            }
        }

        DB::transaction(function () use ($return) {
            if ($return->stock_movement_id) {
                $this->stockService->reverse($return->stock_movement_id);
            }

            $this->requirementRepo->incrementReturned($return->job_card_bom_requirement_id, -1 * (float) $return->returned_qty);
            $this->returnRepo->delete($return->id);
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

<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Repositories\StockIssueRepository;
use App\Repositories\StockRequisitionRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockIssueService
{
    public function __construct(
        protected StockIssueRepository $issueRepo,
        protected StockRequisitionRepository $requisitionRepo,
        protected StockService $stockService
    ) {
    }

    public function issue(int $stockRequisitionId, array $data)
    {
        $stockRequisition = $this->requisitionRepo->findById($stockRequisitionId);

        if ($stockRequisition->status !== StockRequisition::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Only an approved stock requisition can be issued against.',
            ]);
        }

        return DB::transaction(function () use ($stockRequisition, $data) {
            $issues = collect();

            foreach ($data['lines'] as $line) {
                $requisitionItem = $stockRequisition->items->firstWhere('id', (int) $line['stock_requisition_item_id']);

                if (! $requisitionItem) {
                    throw ValidationException::withMessages([
                        'stock_requisition_item_id' => 'The item does not belong to this stock requisition.',
                    ]);
                }

                $item = ItemMaster::findOrFail($requisitionItem->item_id);
                $qty = (float) $line['issued_qty'];

                if ($qty > (float) $requisitionItem->pending_qty) {
                    throw ValidationException::withMessages([
                        'issued_qty' => "Issued quantity exceeds the pending quantity for item {$item->item_name}.",
                    ]);
                }

                $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no') : 'GENERAL';
                $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no') : 'NA';

                $issue = $this->issueRepo->create([
                    'stock_requisition_item_id' => $requisitionItem->id,
                    'item_id' => $item->id,
                    'store_location_id' => $line['store_location_id'],
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'issued_qty' => $qty,
                    'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                    'issued_by' => Auth::id(),
                ]);

                $movement = $this->stockService->stockOut([
                    'item_id' => $item->id,
                    'location_id' => $line['store_location_id'],
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'qty' => $qty,
                    'transaction_type' => StockMovement::TYPE_GENERAL_ISSUE,
                    'trans_id' => $stockRequisition->id,
                    'trans_item_id' => $issue->id,
                ]);

                $issue->update(['stock_movement_id' => $movement->id]);
                $requisitionItem->decrement('pending_qty', $qty);

                $issues->push($issue->fresh(StockIssueRepository::EAGER_LOADS));
            }

            $this->closeIfFullyIssued($stockRequisition);

            return $issues;
        });
    }

    public function issueDirect(array $data)
    {
        return DB::transaction(function () use ($data) {
            $issues = collect();

            foreach ($data['lines'] as $line) {
                $item = ItemMaster::findOrFail($line['item_id']);
                $qty = (float) $line['issued_qty'];

                $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no') : 'GENERAL';
                $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no') : 'NA';

                $issue = $this->issueRepo->create([
                    'stock_requisition_item_id' => null,
                    'item_id' => $item->id,
                    'store_location_id' => $line['store_location_id'],
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'issued_qty' => $qty,
                    'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                    'issued_by' => Auth::id(),
                    'issued_to' => $data['issued_to'],
                ]);

                $movement = $this->stockService->stockOut([
                    'item_id' => $item->id,
                    'location_id' => $line['store_location_id'],
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'qty' => $qty,
                    'transaction_type' => StockMovement::TYPE_DIRECT_ISSUE,
                    'trans_id' => $issue->id,
                    'trans_item_id' => $issue->id,
                ]);

                $issue->update(['stock_movement_id' => $movement->id]);

                $issues->push($issue->fresh(StockIssueRepository::EAGER_LOADS));
            }

            return $issues;
        });
    }

    public function getIssues(int $stockRequisitionId)
    {
        return $this->issueRepo->findByRequisition($stockRequisitionId);
    }

    public function getAllIssues(array $filters, int $perPage = 15)
    {
        return $this->issueRepo->findAll($filters, $perPage);
    }

    protected function closeIfFullyIssued(StockRequisition $stockRequisition): void
    {
        $allIssued = $stockRequisition->items()->where('pending_qty', '>', 0)->doesntExist();

        if ($allIssued) {
            $stockRequisition->update([
                'status' => StockRequisition::STATUS_CLOSED,
                'updated_by' => Auth::id(),
            ]);
        }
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

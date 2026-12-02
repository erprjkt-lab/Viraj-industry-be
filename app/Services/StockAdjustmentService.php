<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Repositories\StockAdjustmentRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    public function __construct(
        protected StockAdjustmentRepository $repo,
        protected StockService $stockService
    ) {
    }

    public function createAdjustment(array $data)
    {
        $lines = $data['items'];
        unset($data['items']);

        $items = $this->computeVariance($lines, (int) $data['location_id']);

        $data['status'] = StockAdjustment::STATUS_PENDING_APPROVAL;
        $data['reason'] = $data['reason'] ?? StockAdjustment::REASON_PHYSICAL_COUNT;
        $data['adjustment_number'] = $this->repo->nextAdjustmentNumber();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->repo->create($data, $items);
    }

    public function updateAdjustment(int $id, array $data)
    {
        $stockAdjustment = $this->repo->findById($id);

        $this->ensureIsPendingApproval($stockAdjustment);

        $items = null;

        if (array_key_exists('items', $data)) {
            $locationId = (int) ($data['location_id'] ?? $stockAdjustment->location_id);
            $items = $this->computeVariance($data['items'], $locationId);
        }

        unset($data['items']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function getAdjustments(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getAdjustmentById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function deleteAdjustment(int $id)
    {
        $stockAdjustment = $this->repo->findById($id);

        $this->ensureIsPendingApproval($stockAdjustment);

        return $this->repo->delete($id);
    }

    public function approve(int $id)
    {
        $stockAdjustment = $this->repo->findById($id);

        $this->ensureIsPendingApproval($stockAdjustment);

        if ($stockAdjustment->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'At least one item is required to approve a stock adjustment.',
            ]);
        }

        return DB::transaction(function () use ($stockAdjustment) {
            foreach ($stockAdjustment->items as $adjustmentItem) {
                $variance = (float) $adjustmentItem->variance_qty;

                if ($variance === 0.0) {
                    continue;
                }

                $params = [
                    'item_id' => $adjustmentItem->item_id,
                    'location_id' => $stockAdjustment->location_id,
                    'batch_no' => $adjustmentItem->batch_no,
                    'heat_no' => $adjustmentItem->heat_no,
                    'serial_no' => $adjustmentItem->serial_no,
                    'qty' => abs($variance),
                    'trans_id' => $stockAdjustment->id,
                    'trans_item_id' => $adjustmentItem->id,
                ];

                if ($variance > 0) {
                    $params['transaction_type'] = StockMovement::TYPE_ADJUSTMENT_IN;
                    $this->stockService->stockIn($params);
                } else {
                    $params['transaction_type'] = StockMovement::TYPE_ADJUSTMENT_OUT;
                    $this->stockService->stockOut($params);
                }
            }

            $stockAdjustment->update([
                'status' => StockAdjustment::STATUS_APPROVED,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'updated_by' => Auth::id(),
            ]);

            return $stockAdjustment->fresh(StockAdjustmentRepository::EAGER_LOADS);
        });
    }

    protected function ensureIsPendingApproval(StockAdjustment $stockAdjustment): void
    {
        if ($stockAdjustment->status !== StockAdjustment::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'This action is only allowed while the stock adjustment is pending approval.',
            ]);
        }
    }

    /**
     * Snapshot system_qty and compute variance_qty for each line against the
     * current stock balance. Used by both create and update — recomputed on
     * every save since the system balance may have moved since the line was
     * first drafted.
     */
    protected function computeVariance(array $lines, int $locationId): array
    {
        return array_map(function (array $line) use ($locationId) {
            $item = ItemMaster::findOrFail($line['item_id']);

            $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no') : 'GENERAL';
            $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no') : 'NA';
            $serialNo = $item->serial_tracking ? $this->requireField($line, 'serial_no') : 'NA';

            $systemQty = (float) $this->stockService->getBalance(
                (int) $line['item_id'],
                $locationId,
                $batchNo,
                $heatNo,
                $serialNo
            );

            $line['batch_no'] = $batchNo;
            $line['heat_no'] = $heatNo;
            $line['serial_no'] = $serialNo;
            $line['system_qty'] = $systemQty;
            $line['variance_qty'] = round((float) $line['physical_qty'] - $systemQty, 3);

            return $line;
        }, $lines);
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

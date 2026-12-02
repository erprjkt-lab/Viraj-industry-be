<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\StockMovement;
use App\Models\StockTransferItem;
use App\Repositories\StockTransferRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    public function __construct(
        protected StockTransferRepository $repo,
        protected StockService $stockService
    ) {
    }

    public function create(array $data)
    {
        $items = $data['items'] ?? [];

        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'At least one item is required.',
            ]);
        }

        $fromLocationId = $data['from_location_id'] ?? null;
        $toLocationId = $data['to_location_id'] ?? null;

        if (empty($fromLocationId) || empty($toLocationId)) {
            throw ValidationException::withMessages([
                'to_location_id' => 'from_location_id and to_location_id are both required.',
            ]);
        }

        if ((int) $fromLocationId === (int) $toLocationId) {
            throw ValidationException::withMessages([
                'to_location_id' => 'from_location_id and to_location_id must be different.',
            ]);
        }

        return DB::transaction(function () use ($data, $items, $fromLocationId, $toLocationId) {
            $entryNumber = ! empty($data['transfer_number']) ? $data['transfer_number'] : $this->repo->nextTransferNumber();

            $stockTransfer = $this->repo->create([
                'transfer_number' => $entryNumber,
                'transfer_date' => $data['transfer_date'],
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocationId,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            foreach ($items as $index => $line) {
                $itemId = $line['item_id'] ?? null;
                $qty = $line['qty'] ?? null;

                if (empty($itemId)) {
                    throw ValidationException::withMessages(['items.' . $index . '.item_id' => 'item_id is required.']);
                }

                if (empty($qty) || (float) $qty <= 0) {
                    throw ValidationException::withMessages(['items.' . $index . '.qty' => 'qty must be greater than 0.']);
                }

                $item = ItemMaster::findOrFail($itemId);

                $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no', $index) : 'GENERAL';
                $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no', $index) : 'NA';
                $serialNo = $item->serial_tracking ? $this->requireField($line, 'serial_no', $index) : 'NA';
                $remarks = (isset($line['remarks']) && $line['remarks'] !== '') ? $line['remarks'] : null;

                $stockTransferItem = StockTransferItem::create([
                    'stock_transfer_id' => $stockTransfer->id,
                    'item_id' => $item->id,
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'serial_no' => $serialNo,
                    'qty' => $qty,
                    'remarks' => $remarks,
                ]);

                [$outMovement, $inMovement] = $this->stockService->moveStock(
                    [
                        'item_id' => $item->id,
                        'location_id' => $fromLocationId,
                        'batch_no' => $batchNo,
                        'heat_no' => $heatNo,
                        'serial_no' => $serialNo,
                        'qty' => $qty,
                        'transaction_type' => StockMovement::TYPE_STOCK_TRANSFER,
                        'trans_id' => $stockTransfer->id,
                        'trans_item_id' => $stockTransferItem->id,
                        'transaction_date' => $data['transfer_date'],
                    ],
                    [
                        'item_id' => $item->id,
                        'location_id' => $toLocationId,
                        'batch_no' => $batchNo,
                        'heat_no' => $heatNo,
                        'serial_no' => $serialNo,
                        'qty' => $qty,
                        'transaction_type' => StockMovement::TYPE_STOCK_TRANSFER,
                        'trans_id' => $stockTransfer->id,
                        'trans_item_id' => $stockTransferItem->id,
                        'transaction_date' => $data['transfer_date'],
                    ]
                );

                $stockTransferItem->update([
                    'stock_movement_out_id' => $outMovement->id,
                    'stock_movement_in_id' => $inMovement->id,
                ]);
            }

            return $this->repo->findById($stockTransfer->id);
        });
    }

    public function getById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function getAll(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function delete(int $id): void
    {
        $stockTransfer = $this->repo->findById($id);

        // Reversing the IN leg removes qty from the destination — if some of it
        // was already consumed there, that would drive the destination negative.
        // The OUT-leg reversal (adding back to source) never needs this check.
        foreach ($stockTransfer->items as $item) {
            if (! $item->stock_movement_in_id) {
                continue;
            }

            $currentBalance = (float) $this->stockService->getBalance(
                $item->item_id,
                $stockTransfer->to_location_id,
                $item->batch_no,
                $item->heat_no,
                $item->serial_no
            );

            if ($currentBalance < (float) $item->qty - 0.001) {
                $consumed = round((float) $item->qty - $currentBalance, 3);

                throw ValidationException::withMessages([
                    'stock_transfer_id' => "Cannot delete: {$consumed} qty transferred in by this entry (item #{$item->item_id}, batch {$item->batch_no}, heat {$item->heat_no}) has already been consumed at the destination. Reversing would make stock negative — adjust the balance down manually (Stock Adjustment) instead.",
                ]);
            }
        }

        DB::transaction(function () use ($stockTransfer) {
            foreach ($stockTransfer->items as $item) {
                if ($item->stock_movement_out_id) {
                    $this->stockService->reverse($item->stock_movement_out_id);
                }

                if ($item->stock_movement_in_id) {
                    $this->stockService->reverse($item->stock_movement_in_id);
                }
            }

            $this->repo->delete($stockTransfer->id);
        });
    }

    protected function requireField(array $data, string $field, int $index): string
    {
        if (empty($data[$field])) {
            throw ValidationException::withMessages([
                'items.' . $index . '.' . $field => "The {$field} field is required for this item's tracking configuration.",
            ]);
        }

        return $data[$field];
    }
}

<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\OpeningStockItem;
use App\Models\StockMovement;
use App\Repositories\OpeningStockRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpeningStockService
{
    public function __construct(
        protected OpeningStockRepository $repo,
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

        return DB::transaction(function () use ($data, $items) {
            $entryNumber = ! empty($data['entry_number']) ? $data['entry_number'] : $this->repo->nextEntryNumber();

            $openingStock = $this->repo->create([
                'entry_number' => $entryNumber,
                'entry_date' => $data['entry_date'],
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            foreach ($items as $index => $line) {
                $itemId = $line['item_id'] ?? null;
                $locationId = $line['location_id'] ?? null;
                $qty = $line['qty'] ?? null;

                if (empty($itemId)) {
                    throw ValidationException::withMessages(['items.' . $index . '.item_id' => 'item_id is required.']);
                }

                if (empty($locationId)) {
                    throw ValidationException::withMessages(['items.' . $index . '.location_id' => 'location_id is required.']);
                }

                if (empty($qty) || (float) $qty <= 0) {
                    throw ValidationException::withMessages(['items.' . $index . '.qty' => 'qty must be greater than 0.']);
                }

                $item = ItemMaster::findOrFail($itemId);

                $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no', $index) : 'GENERAL';
                $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no', $index) : 'NA';
                $serialNo = $item->serial_tracking ? $this->requireField($line, 'serial_no', $index) : 'NA';
                $rate = (isset($line['rate']) && $line['rate'] !== '') ? $line['rate'] : null;
                $remarks = (isset($line['remarks']) && $line['remarks'] !== '') ? $line['remarks'] : null;

                $openingStockItem = OpeningStockItem::create([
                    'opening_stock_id' => $openingStock->id,
                    'item_id' => $item->id,
                    'location_id' => $locationId,
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'serial_no' => $serialNo,
                    'qty' => $qty,
                    'rate' => $rate,
                    'remarks' => $remarks,
                ]);

                $movement = $this->stockService->stockIn([
                    'item_id' => $item->id,
                    'location_id' => $locationId,
                    'batch_no' => $batchNo,
                    'heat_no' => $heatNo,
                    'serial_no' => $serialNo,
                    'qty' => $qty,
                    'rate' => $rate,
                    'transaction_type' => StockMovement::TYPE_OPENING_STOCK,
                    'trans_id' => $openingStock->id,
                    'trans_item_id' => $openingStockItem->id,
                    'transaction_date' => $data['entry_date'],
                ]);

                $openingStockItem->update(['stock_movement_id' => $movement->id]);
            }

            return $this->repo->findById($openingStock->id);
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
        $openingStock = $this->repo->findById($id);

        // reverse() subtracts the ORIGINAL posted qty, not the current balance — if
        // any of it has already been consumed elsewhere (issue, sale, etc.), blindly
        // reversing would drive that item/location/batch/heat/serial bucket negative.
        // Check every line can actually absorb its own full reversal before touching
        // any of them, so a short line blocks the whole delete instead of partially
        // reversing some lines and leaving the entry half-undone.
        foreach ($openingStock->items as $item) {
            if (! $item->stock_movement_id) {
                continue;
            }

            $currentBalance = (float) $this->stockService->getBalance(
                $item->item_id,
                $item->location_id,
                $item->batch_no,
                $item->heat_no,
                $item->serial_no
            );

            if ($currentBalance < (float) $item->qty - 0.001) {
                $consumed = round((float) $item->qty - $currentBalance, 3);

                throw ValidationException::withMessages([
                    'opening_stock_id' => "Cannot delete: {$consumed} qty posted by this entry (item #{$item->item_id}, batch {$item->batch_no}, heat {$item->heat_no}) has already been consumed elsewhere. Reversing would make stock negative — adjust the balance down manually (Stock Adjustment) instead.",
                ]);
            }
        }

        DB::transaction(function () use ($openingStock) {
            foreach ($openingStock->items as $item) {
                if ($item->stock_movement_id) {
                    $this->stockService->reverse($item->stock_movement_id);
                }
            }

            $this->repo->delete($openingStock->id);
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

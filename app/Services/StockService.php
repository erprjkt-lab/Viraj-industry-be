<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\ItemStock;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function stockIn(array $params): StockMovement
    {
        return DB::transaction(function () use ($params) {
            $key = $this->buildKey($params);
            $stock = $this->lockOrCreateItemStock($key);

            $qty = (float) $params['qty'];
            $newQty = (float) $stock->qty + $qty;

            if (! empty($params['rate'])) {
                $existingValue = (float) $stock->qty * (float) ($stock->avg_rate ?? 0);
                $incomingValue = $qty * (float) $params['rate'];
                $stock->avg_rate = $newQty > 0 ? round(($existingValue + $incomingValue) / $newQty, 2) : $params['rate'];
            }

            $stock->qty = $newQty;
            $stock->save();

            return StockMovement::create($this->movementData($params, $key, StockMovement::IN));
        });
    }

    public function stockOut(array $params, bool $allowNegative = false): StockMovement
    {
        return DB::transaction(function () use ($params, $allowNegative) {
            $key = $this->buildKey($params);
            $stock = $this->lockOrCreateItemStock($key);

            $newQty = (float) $stock->qty - (float) $params['qty'];

            if ($newQty < 0 && ! $allowNegative) {
                throw ValidationException::withMessages([
                    'qty' => 'Insufficient stock balance for this item/location/batch/heat/serial combination.',
                ]);
            }

            $stock->qty = $newQty;
            $stock->save();

            return StockMovement::create($this->movementData($params, $key, StockMovement::OUT));
        });
    }

    public function moveStock(array $fromParams, array $toParams): array
    {
        return DB::transaction(function () use ($fromParams, $toParams) {
            $out = $this->stockOut($fromParams);
            $in = $this->stockIn($toParams);

            return [$out, $in];
        });
    }

    public function reverse(int $transactionId): StockMovement
    {
        return DB::transaction(function () use ($transactionId) {
            $original = StockMovement::findOrFail($transactionId);

            $params = [
                'item_id' => $original->item_id,
                'location_id' => $original->location_id,
                'batch_no' => $original->batch_no,
                'heat_no' => $original->heat_no,
                'serial_no' => $original->serial_no,
                'qty' => $original->quantity,
                'rate' => $original->rate,
                'transaction_type' => StockMovement::TYPE_REVERSAL,
                'trans_id' => $original->trans_id,
                'trans_item_id' => $original->trans_item_id,
                'transaction_date' => now(),
            ];

            $movement = $original->in_out === StockMovement::IN
                ? $this->stockOut($params, true)
                : $this->stockIn($params);

            $movement->reference_movement_id = $original->id;
            $movement->save();

            return $movement;
        });
    }

    public function getBalance(int $itemId, int $locationId, string $batchNo, string $heatNo, string $serialNo): string
    {
        $stock = ItemStock::where([
            'item_id' => $itemId,
            'location_id' => $locationId,
            'batch_no' => $batchNo,
            'heat_no' => $heatNo,
            'serial_no' => $serialNo,
        ])->first();

        return $stock ? (string) $stock->qty : '0.000';
    }

    public function getBalanceGroupedByLocation(int $itemId, array $filters = []): Collection
    {
        $query = ItemStock::with('location')->where('item_id', $itemId)->where('qty', '!=', 0);

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (! empty($filters['batch_no'])) {
            $query->where('batch_no', $filters['batch_no']);
        }

        if (! empty($filters['heat_no'])) {
            $query->where('heat_no', $filters['heat_no']);
        }

        return $query->orderBy('location_id')->get();
    }

    // Delivery Challan / Sales Invoice line forms need per-location/batch/heat
    // rows for many items at once; this replaces one getBalanceGroupedByLocation()
    // call per line with a single query, grouped by item_id for the caller.
    public function getBalanceGroupedByLocationForItems(array $itemIds, array $filters = []): Collection
    {
        $query = ItemStock::with('location')->whereIn('item_id', $itemIds)->where('qty', '!=', 0);

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (! empty($filters['batch_no'])) {
            $query->where('batch_no', $filters['batch_no']);
        }

        if (! empty($filters['heat_no'])) {
            $query->where('heat_no', $filters['heat_no']);
        }

        return $query->orderBy('item_id')->orderBy('location_id')->get()->groupBy('item_id');
    }

    // Delivery Challan / Direct Invoice need the total available qty for many
    // items at once (one line per item); this replaces one getBalance() call
    // per line with a single grouped query.
    public function getBalancesForItems(array $itemIds, ?int $locationId = null): Collection
    {
        $query = ItemStock::whereIn('item_id', $itemIds)->where('qty', '!=', 0);

        if (! empty($locationId)) {
            $query->where('location_id', $locationId);
        }

        return $query->selectRaw('item_id, sum(qty) as qty')
            ->groupBy('item_id')
            ->get();
    }

    public function getLedger(array $filters, int $perPage = 15)
    {
        $query = StockMovement::query()->with(['item', 'location']);

        if (! empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (! empty($filters['transaction_type'])) {
            $query->where('transaction_type', $filters['transaction_type']);
        }

        if (! empty($filters['batch_no'])) {
            $query->where('batch_no', $filters['batch_no']);
        }

        if (! empty($filters['heat_no'])) {
            $query->where('heat_no', $filters['heat_no']);
        }

        if (! empty($filters['trans_id'])) {
            $query->where('trans_id', $filters['trans_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('transaction_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('transaction_date', '<=', $filters['to_date']);
        }

        return $query->latest('transaction_date')->latest('id')->paginate($perPage);
    }

    public function getReorderAlerts(): Collection
    {
        return ItemMaster::query()
            ->whereNotNull('reorder_level')
            ->withSum('itemStocks as current_qty', 'qty')
            ->get()
            ->filter(fn (ItemMaster $item) => (float) ($item->current_qty ?? 0) < (float) $item->reorder_level)
            ->map(function (ItemMaster $item) {
                $currentQty = (float) ($item->current_qty ?? 0);

                return [
                    'item_id' => $item->id,
                    'item_code' => $item->item_code,
                    'item_name' => $item->item_name,
                    'current_qty' => $currentQty,
                    'reorder_level' => (float) $item->reorder_level,
                    'shortfall' => round((float) $item->reorder_level - $currentQty, 3),
                ];
            })
            ->values();
    }

    protected function buildKey(array $params): array
    {
        return [
            'item_id' => $params['item_id'],
            'location_id' => $params['location_id'],
            'batch_no' => $params['batch_no'] ?? 'GENERAL',
            'heat_no' => $params['heat_no'] ?? 'NA',
            'serial_no' => $params['serial_no'] ?? 'NA',
        ];
    }

    protected function lockOrCreateItemStock(array $key): ItemStock
    {
        $stock = ItemStock::where($key)->lockForUpdate()->first();

        if ($stock) {
            return $stock;
        }

        try {
            ItemStock::create(array_merge($key, ['qty' => 0]));
        } catch (QueryException $e) {
            // Unique constraint race: another transaction inserted this key first.
        }

        return ItemStock::where($key)->lockForUpdate()->firstOrFail();
    }

    protected function movementData(array $params, array $key, int $inOut): array
    {
        return array_merge($key, [
            'transaction_type' => $params['transaction_type'],
            'trans_id' => $params['trans_id'],
            'trans_item_id' => $params['trans_item_id'],
            'transaction_date' => $params['transaction_date'] ?? now(),
            'quantity' => $params['qty'],
            'in_out' => $inOut,
            'rate' => $params['rate'] ?? null,
            'created_by' => Auth::id(),
        ]);
    }
}

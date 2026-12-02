<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemStockResource;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends ApiController
{
    public function __construct(private StockService $stockService)
    {
        $this->middleware('permission:read stock')->only(['balance', 'balances', 'balancesBatch', 'ledger', 'reorderAlerts']);
    }

    public function balances(Request $request)
    {
        $data = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:item_master,id'],
            'location_id' => ['nullable', 'integer', 'exists:location_master,id'],
        ]);

        $balances = $this->stockService->getBalancesForItems($data['item_ids'], $data['location_id'] ?? null);

        return $this->success('Stock balances retrieved', $balances->mapWithKeys(fn ($row) => [
            $row->item_id => (string) $row->qty,
        ]));
    }

    /**
     * Per-lot stock rows (location/batch/heat) for many items in one call —
     * Delivery Challan / Sales Invoice line forms otherwise call `balance`
     * once per line.
     */
    public function balancesBatch(Request $request)
    {
        $data = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:item_master,id'],
            'location_id' => ['nullable', 'integer', 'exists:location_master,id'],
            'batch_no' => ['nullable', 'string'],
            'heat_no' => ['nullable', 'string'],
        ]);

        $grouped = $this->stockService->getBalanceGroupedByLocationForItems($data['item_ids'], $data);

        $result = [];
        foreach ($data['item_ids'] as $itemId) {
            $result[$itemId] = ItemStockResource::collection($grouped->get($itemId, collect()));
        }

        return $this->success('Stock balances retrieved', $result);
    }

    public function balance(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:item_master,id'],
            'location_id' => ['nullable', 'integer', 'exists:location_master,id'],
            'batch_no' => ['nullable', 'string'],
            'heat_no' => ['nullable', 'string'],
        ]);

        if (! empty($data['location_id'])) {
            $balance = $this->stockService->getBalance(
                (int) $data['item_id'],
                (int) $data['location_id'],
                $data['batch_no'] ?? 'GENERAL',
                $data['heat_no'] ?? 'NA',
                'NA'
            );

            return $this->success('Stock balance retrieved', ['balance' => $balance]);
        }

        $balances = $this->stockService->getBalanceGroupedByLocation((int) $data['item_id'], $data);

        return $this->success('Stock balance retrieved', ItemStockResource::collection($balances));
    }

    public function ledger(Request $request)
    {
        $filters = $request->validate([
            'item_id' => ['nullable', 'integer', 'exists:item_master,id'],
            'location_id' => ['nullable', 'integer', 'exists:location_master,id'],
            'transaction_type' => ['nullable', 'integer', 'in:' . implode(',', array_keys(StockMovement::TYPE_LABELS))],
            'batch_no' => ['nullable', 'string'],
            'heat_no' => ['nullable', 'string'],
            'trans_id' => ['nullable', 'integer'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
        ]);

        $movements = $this->stockService->getLedger($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Stock ledger retrieved', StockMovementResource::collection($movements), $movements);
    }

    public function reorderAlerts()
    {
        $alerts = $this->stockService->getReorderAlerts();

        return $this->success('Reorder alerts retrieved', $alerts);
    }
}

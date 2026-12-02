<?php

namespace App\Services;

use App\Models\DeliveryChallan;
use App\Models\DeliveryChallanItemStock;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\StockMovement;
use App\Repositories\DeliveryChallanItemRepository;
use App\Repositories\DeliveryChallanRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryChallanService
{
    public function __construct(
        protected DeliveryChallanRepository $repo,
        protected DeliveryChallanItemRepository $itemRepo,
        protected StockService $stockService
    ) {
    }

    // Single creation path. Each line either references a sales_order_item_id
    // (dispatch against that order line, wherever it's from) or is a fully
    // direct line — so one challan can mix items from several sales orders,
    // or none at all.
    public function create(array $data): DeliveryChallan
    {
        $this->ensureActiveCustomer($data['party_id']);

        return DB::transaction(function () use ($data) {
            $challan = $this->repo->create([
                'party_id' => $data['party_id'],
                'party_state_code' => $data['party_state_code'] ?? null,
                'gstin' => $data['gstin'] ?? null,
                'gst_type' => $data['gst_type'] ?? null,
                'challan_date' => $data['challan_date'],
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'lr_no' => $data['lr_no'] ?? null,
                'lr_date' => $data['lr_date'] ?? null,
                'transporter_name' => $data['transporter_name'] ?? null,
                'status' => DeliveryChallan::STATUS_DISPATCHED,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $touchedOrderIds = [];

            foreach ($data['items'] as $line) {
                $orderId = $this->applyLine($challan, $line, (int) $data['party_id']);

                if ($orderId) {
                    $touchedOrderIds[$orderId] = true;
                }
            }

            foreach (array_keys($touchedOrderIds) as $orderId) {
                $this->advanceOrderStatusIfFullyDispatched($orderId);
            }

            return $this->repo->findById($challan->id);
        });
    }

    protected function applyLine(DeliveryChallan $challan, array $line, int $partyId): ?int
    {
        if (empty($line['sales_order_item_id'])) {
            $this->createLine($challan, null, $line);

            return null;
        }

        /** @var SalesOrderItem $orderItem */
        $orderItem = SalesOrderItem::with('salesOrder')->findOrFail($line['sales_order_item_id']);
        $order = $orderItem->salesOrder;

        if ($order->status !== SalesOrder::STATUS_CONFIRMED) {
            throw ValidationException::withMessages([
                'sales_order_item_id' => 'Only items on a confirmed sales order can be dispatched.',
            ]);
        }

        if ((int) $order->party_id !== $partyId) {
            throw ValidationException::withMessages([
                'sales_order_item_id' => 'This sales order line belongs to a different customer than the challan.',
            ]);
        }

        $pending = (float) $orderItem->qty - (float) $orderItem->dispatch_qty;
        $dispatchQty = array_sum(array_column($line['stocks'], 'qty'));

        if ($dispatchQty > $pending + 0.001) {
            throw ValidationException::withMessages([
                'stocks' => "Dispatched quantity exceeds the pending balance on this order line ({$pending}).",
            ]);
        }

        $this->createLine($challan, $orderItem, $line);

        $orderItem->increment('dispatch_qty', $dispatchQty);

        return $order->id;
    }

    public function cancel(int $id)
    {
        $challan = $this->repo->findById($id);

        if ($challan->status !== DeliveryChallan::STATUS_DISPATCHED) {
            throw ValidationException::withMessages([
                'status' => 'Only a dispatched challan can be cancelled.',
            ]);
        }

        if ($challan->items->contains(fn ($item) => (float) $item->billed_qty > 0)) {
            throw ValidationException::withMessages([
                'status' => 'This delivery challan has already been billed and cannot be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($challan) {
            $touchedOrderIds = [];

            foreach ($challan->items as $item) {
                foreach ($item->stocks as $stockLine) {
                    $this->stockService->reverse($stockLine->stock_movement_id);
                }

                if ($item->sales_order_item_id) {
                    $orderItem = SalesOrderItem::find($item->sales_order_item_id);

                    SalesOrderItem::whereKey($item->sales_order_item_id)
                        ->decrement('dispatch_qty', $item->dispatch_qty);

                    if ($orderItem) {
                        $touchedOrderIds[$orderItem->sales_order_id] = true;
                    }
                }
            }

            foreach (array_keys($touchedOrderIds) as $orderId) {
                $order = SalesOrder::find($orderId);

                if ($order && $order->status === SalesOrder::STATUS_CLOSED) {
                    $order->update(['status' => SalesOrder::STATUS_CONFIRMED]);
                }
            }

            $challan->update(['status' => DeliveryChallan::STATUS_CANCELLED]);

            return $this->repo->findById($challan->id);
        });
    }

    public function getChallans(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getChallanById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function getChallansForOrder(int $salesOrderId)
    {
        return $this->repo->findByOrder($salesOrderId);
    }

    protected function createLine(DeliveryChallan $challan, ?SalesOrderItem $orderItem, array $line): void
    {
        $item = ItemMaster::findOrFail($line['item_id'] ?? $orderItem?->item_id);

        $dispatchQty = array_sum(array_column($line['stocks'], 'qty'));

        $rate = (float) ($line['rate'] ?? $orderItem?->rate ?? 0);
        $useOverride = $orderItem !== null && (float) $rate !== (float) $orderItem->rate;

        $gross = $dispatchQty * $rate;
        $discountPercent = (float) ($line['discount_percent'] ?? $orderItem?->discount_percent ?? 0);
        $discountAmount = array_key_exists('discount_amount', $line) && $line['discount_amount'] !== null
            ? (float) $line['discount_amount']
            : round($gross * $discountPercent / 100, 4);

        $taxable = $gross - $discountAmount;
        $taxPercent = (float) ($line['tax_percent'] ?? $orderItem?->tax_percent ?? 0);
        $taxAmount = array_key_exists('tax_amount', $line) && $line['tax_amount'] !== null
            ? (float) $line['tax_amount']
            : round($taxable * $taxPercent / 100, 4);

        $challanItem = $this->itemRepo->create([
            'delivery_challan_id' => $challan->id,
            'sales_order_item_id' => $orderItem?->id,
            'item_id' => $item->id,
            'uom_id' => $line['uom_id'] ?? $orderItem?->uom_id,
            'dispatch_qty' => $dispatchQty,
            'rate' => $rate,
            'order_rate' => $useOverride ? $orderItem->rate : null,
            'discount_percent' => $discountPercent,
            'discount_amount' => round($discountAmount, 4),
            'tax_percent' => $taxPercent,
            'tax_amount' => round($taxAmount, 4),
            'line_total' => round($taxable + $taxAmount, 4),
            'billed_qty' => 0,
            'item_remark' => $line['item_remark'] ?? null,
        ]);

        foreach ($line['stocks'] as $stockLine) {
            $this->stockOutLine($challan, $challanItem->id, $item, $stockLine);
        }
    }

    protected function stockOutLine(DeliveryChallan $challan, int $challanItemId, ItemMaster $item, array $stockLine): void
    {
        [$batchNo, $heatNo, $serialNo] = $this->resolveTracking($item, $stockLine);

        $stockRow = DeliveryChallanItemStock::create([
            'delivery_challan_item_id' => $challanItemId,
            'location_id' => $stockLine['location_id'],
            'batch_no' => $batchNo,
            'heat_no' => $heatNo,
            'serial_no' => $serialNo,
            'qty' => $stockLine['qty'],
            'stock_movement_id' => null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        $movement = $this->stockService->stockOut([
            'item_id' => $item->id,
            'location_id' => $stockLine['location_id'],
            'batch_no' => $batchNo,
            'heat_no' => $heatNo,
            'serial_no' => $serialNo,
            'qty' => $stockLine['qty'],
            'transaction_type' => StockMovement::TYPE_SALES_ISSUE,
            'trans_id' => $challan->id,
            'trans_item_id' => $stockRow->id,
        ]);

        $stockRow->update(['stock_movement_id' => $movement->id]);
    }

    protected function resolveTracking(ItemMaster $item, array $line): array
    {
        $batchNo = $item->batch_tracking ? $this->requireField($line, 'batch_no') : 'GENERAL';
        $heatNo = $item->heat_tracking ? $this->requireField($line, 'heat_no') : 'NA';
        $serialNo = $item->serial_tracking ? $this->requireField($line, 'serial_no') : 'NA';

        return [$batchNo, $heatNo, $serialNo];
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

    protected function advanceOrderStatusIfFullyDispatched(int $salesOrderId): void
    {
        $order = SalesOrder::with('items')->findOrFail($salesOrderId);

        $fullyDispatched = $order->items->every(
            fn (SalesOrderItem $item) => (float) $item->qty - (float) $item->dispatch_qty <= 0.001
        );

        if ($fullyDispatched) {
            $order->update(['status' => SalesOrder::STATUS_CLOSED]);
        }
    }

    protected function ensureActiveCustomer(int $partyId): void
    {
        $exists = PartyMaster::where('id', $partyId)
            ->where('role', 'customer')
            ->where('status', 1)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'party_id' => 'The selected customer is invalid or inactive.',
            ]);
        }
    }
}

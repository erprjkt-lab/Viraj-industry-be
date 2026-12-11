<?php

namespace App\Services;

use App\Models\DeliveryChallanItem;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesInvoiceItemStock;
use App\Models\StockMovement;
use App\Repositories\DeliveryChallanItemRepository;
use App\Repositories\SalesInvoiceItemRepository;
use App\Repositories\SalesInvoiceRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesInvoiceService
{
    public function __construct(
        protected SalesInvoiceRepository $repo,
        protected SalesInvoiceItemRepository $itemRepo,
        protected DeliveryChallanItemRepository $challanItemRepo,
        protected StockService $stockService
    ) {
    }

    // Direct invoice: no delivery challan happened first, so goods are
    // leaving right now — this path performs a real stock-out per line,
    // same multi-batch/multi-location breakdown as DeliveryChallanService.
    public function createDirect(array $data)
    {
        $this->ensureActiveCustomer($data['party_id']);

        return DB::transaction(function () use ($data) {
            $invoice = $this->repo->create([
                'sales_order_id' => null,
                'party_id' => $data['party_id'],
                'party_state_code' => $data['party_state_code'] ?? null,
                'gstin' => $data['gstin'] ?? null,
                'gst_type' => $data['gst_type'] ?? null,
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'transport_mode' => $data['transport_mode'] ?? null,
                'eway_bill_no' => $data['eway_bill_no'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'status' => SalesInvoice::STATUS_DRAFT,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $line) {
                $this->applyDirectLine($invoice, $line);
            }

            $this->rollupTotals($invoice->id, (float) ($data['round_off'] ?? 0));

            return $this->repo->findById($invoice->id);
        });
    }

    // Billing against already-dispatched delivery challan lines — the
    // goods already left at challan time, so this path never touches stock,
    // it only reserves billed_qty on the referenced challan lines.
    public function createFromChallan(array $data)
    {
        return DB::transaction(function () use ($data) {
            $firstChallanItem = DeliveryChallanItem::with('deliveryChallan')
                ->findOrFail($data['items'][0]['delivery_challan_item_id']);
            $challan = $firstChallanItem->deliveryChallan;

            $invoice = $this->repo->create([
                'party_id' => $challan->party_id,
                'party_state_code' => $challan->party_state_code,
                'gstin' => $challan->gstin,
                'gst_type' => $challan->gst_type,
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'transport_mode' => $data['transport_mode'] ?? null,
                'eway_bill_no' => $data['eway_bill_no'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'status' => SalesInvoice::STATUS_DRAFT,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $line) {
                $lineChallanItem = DeliveryChallanItem::with('deliveryChallan')
                    ->findOrFail($line['delivery_challan_item_id']);

                if ((int) $lineChallanItem->deliveryChallan->party_id !== (int) $challan->party_id) {
                    throw ValidationException::withMessages([
                        'delivery_challan_item_id' => 'All invoice lines must belong to delivery challans for the same customer.',
                    ]);
                }

                $this->applyChallanLine($invoice, $line);
            }

            $this->rollupTotals($invoice->id, (float) ($data['round_off'] ?? 0));

            return $this->repo->findById($invoice->id);
        });
    }

    public function getInvoices(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getInvoiceById(int $id)
    {
        return $this->repo->findById($id);
    }

    // Pure status gate — DRAFT to POSTED. All billing/stock side effects
    // already happened at creation time for both paths, not here.
    public function post(int $id)
    {
        $invoice = $this->repo->findById($id);

        if ($invoice->status !== SalesInvoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Only a draft sales invoice can be posted.',
            ]);
        }

        $invoice->update(['status' => SalesInvoice::STATUS_POSTED, 'updated_by' => Auth::id()]);

        return $this->repo->findById($invoice->id);
    }

    public function updateInvoice(int $id, array $data)
    {
        $invoice = $this->repo->findById($id);

        if ($invoice->status !== SalesInvoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A sales invoice can only be edited while in draft status.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $data) {
            if (array_key_exists('items', $data)) {
                $this->unwindItems($invoice);

                foreach ($data['items'] as $line) {
                    $this->applyItem($invoice, $line);
                }

                $roundOff = array_key_exists('round_off', $data) ? (float) $data['round_off'] : (float) $invoice->round_off;
                $this->rollupTotals($invoice->id, $roundOff);
            }

            unset($data['items']);

            if (! empty($data)) {
                $data['updated_by'] = Auth::id();
                $this->repo->update($invoice->id, $data);
            }

            return $this->repo->findById($invoice->id);
        });
    }

    public function deleteInvoice(int $id)
    {
        $invoice = $this->repo->findById($id);

        if ($invoice->status !== SalesInvoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A sales invoice can only be deleted while in draft status.',
            ]);
        }

        DB::transaction(function () use ($invoice) {
            $this->unwindItems($invoice);
            $this->repo->delete($invoice->id);
        });
    }

    public function cancel(int $id)
    {
        $invoice = $this->repo->findById($id);

        if ($invoice->status !== SalesInvoice::STATUS_POSTED) {
            throw ValidationException::withMessages([
                'status' => 'Only a posted sales invoice can be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($invoice) {
            foreach ($invoice->items as $item) {
                $this->reverseItemEffects($item);
            }

            $invoice->update(['status' => SalesInvoice::STATUS_CANCELLED, 'updated_by' => Auth::id()]);

            return $this->repo->findById($invoice->id);
        });
    }

    protected function applyItem(SalesInvoice $invoice, array $line): SalesInvoiceItem
    {
        if (! empty($line['delivery_challan_item_id'])) {
            return $this->applyChallanLine($invoice, $line);
        }

        return $this->applyDirectLine($invoice, $line);
    }

    protected function applyChallanLine(SalesInvoice $invoice, array $line): SalesInvoiceItem
    {
        $challanItem = $this->challanItemRepo->lockById($line['delivery_challan_item_id']);

        $unbilled = (float) $challanItem->dispatch_qty - (float) $challanItem->billed_qty;
        $qty = (float) $line['qty'];

        if ($qty > $unbilled + 0.001) {
            throw ValidationException::withMessages([
                'qty' => "Billed quantity exceeds the unbilled balance on this delivery challan line ({$unbilled}).",
            ]);
        }

        $rate = (float) ($line['rate'] ?? $challanItem->rate);
        $useOverride = (float) $rate !== (float) $challanItem->rate;

        $gross = $qty * $rate;
        $discountPercent = (float) $challanItem->discount_percent;
        $discountAmount = round($gross * $discountPercent / 100, 4);

        $taxable = $gross - $discountAmount;
        $taxPercent = (float) $challanItem->tax_percent;
        $taxAmount = round($taxable * $taxPercent / 100, 4);

        $invoiceItem = $this->itemRepo->create([
            'sales_invoice_id' => $invoice->id,
            'delivery_challan_item_id' => $challanItem->id,
            'item_id' => $challanItem->item_id,
            'uom_id' => $challanItem->uom_id,
            'qty' => $qty,
            'rate' => $rate,
            'challan_rate' => $useOverride ? $challanItem->rate : null,
            'discount_percent' => $discountPercent,
            'discount_amount' => round($discountAmount, 4),
            'tax_percent' => $taxPercent,
            'tax_amount' => round($taxAmount, 4),
            'line_total' => round($taxable + $taxAmount, 4),
            'item_remark' => $line['item_remark'] ?? null,
        ]);

        $this->challanItemRepo->incrementBilled($challanItem->id, $qty);

        return $invoiceItem;
    }

    protected function applyDirectLine(SalesInvoice $invoice, array $line): SalesInvoiceItem
    {
        $item = ItemMaster::findOrFail($line['item_id']);

        $qty = array_sum(array_column($line['stocks'], 'qty'));
        $rate = (float) $line['rate'];
        $gross = $qty * $rate;

        $discountPercent = (float) ($line['discount_percent'] ?? 0);
        $discountAmount = array_key_exists('discount_amount', $line) && $line['discount_amount'] !== null
            ? (float) $line['discount_amount']
            : round($gross * $discountPercent / 100, 4);

        $taxable = $gross - $discountAmount;
        $taxPercent = (float) ($line['tax_percent'] ?? 0);
        $taxAmount = array_key_exists('tax_amount', $line) && $line['tax_amount'] !== null
            ? (float) $line['tax_amount']
            : round($taxable * $taxPercent / 100, 4);

        $invoiceItem = $this->itemRepo->create([
            'sales_invoice_id' => $invoice->id,
            'delivery_challan_item_id' => null,
            'item_id' => $item->id,
            'uom_id' => $line['uom_id'],
            'qty' => $qty,
            'rate' => $rate,
            'challan_rate' => null,
            'discount_percent' => $discountPercent,
            'discount_amount' => round($discountAmount, 4),
            'tax_percent' => $taxPercent,
            'tax_amount' => round($taxAmount, 4),
            'line_total' => round($taxable + $taxAmount, 4),
            'item_remark' => $line['item_remark'] ?? null,
        ]);

        foreach ($line['stocks'] as $stockLine) {
            $this->stockOutLine($invoice, $invoiceItem->id, $item, $stockLine);
        }

        return $invoiceItem;
    }

    protected function stockOutLine(SalesInvoice $invoice, int $invoiceItemId, ItemMaster $item, array $stockLine): void
    {
        [$batchNo, $heatNo, $serialNo] = $this->resolveTracking($item, $stockLine);

        $stockRow = SalesInvoiceItemStock::create([
            'sales_invoice_item_id' => $invoiceItemId,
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
            'trans_id' => $invoice->id,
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

    // Reverses this line's effect on the world (stock or billed_qty)
    // without deleting the line itself — used by cancel(), which keeps the
    // invoice's line history intact.
    protected function reverseItemEffects(SalesInvoiceItem $item): void
    {
        if ($item->delivery_challan_item_id) {
            $this->challanItemRepo->decrementBilled($item->delivery_challan_item_id, (float) $item->qty);

            return;
        }

        foreach ($item->stocks as $stockLine) {
            $this->stockService->reverse($stockLine->stock_movement_id);
        }
    }

    // Used by update()/delete() — reverses effects AND removes the lines,
    // since the item set itself is being replaced or discarded.
    protected function unwindItems(SalesInvoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            $this->reverseItemEffects($item);
            $item->stocks()->delete();
            $item->delete();
        }
    }

    protected function rollupTotals(int $invoiceId, float $roundOff = 0): void
    {
        $items = SalesInvoiceItem::where('sales_invoice_id', $invoiceId)->get();
        $lineTotal = (float) $items->sum(fn ($i) => (float) $i->line_total);

        SalesInvoice::whereKey($invoiceId)->update([
            'taxable_amount' => round($items->sum(fn ($i) => (float) $i->line_total - (float) $i->tax_amount), 4),
            'tax_amount' => round($items->sum(fn ($i) => (float) $i->tax_amount), 4),
            'round_off' => round($roundOff, 4),
            'net_amount' => round($lineTotal + $roundOff, 4),
        ]);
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

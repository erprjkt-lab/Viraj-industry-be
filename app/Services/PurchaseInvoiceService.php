<?php

namespace App\Services;

use App\Models\GrnItem;
use App\Models\PartyMaster;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Repositories\GrnItemRepository;
use App\Repositories\PurchaseInvoiceItemRepository;
use App\Repositories\PurchaseInvoiceRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseInvoiceService
{
    public function __construct(
        protected PurchaseInvoiceRepository $repo,
        protected PurchaseInvoiceItemRepository $itemRepo,
        protected GrnItemRepository $grnItemRepo
    ) {
    }

    // Direct invoice: no GRN reference, e.g. a service/freight bill from the supplier.
    // Never touches stock — stock already moved at GRN/QC-accept time, this is purely
    // an accounts-payable record.
    public function createDirect(array $data)
    {
        $this->ensureActiveSupplier($data['supplier_id']);

        return DB::transaction(function () use ($data) {
            $invoice = $this->repo->create([
                'supplier_id' => $data['supplier_id'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'supplier_invoice_date' => $data['supplier_invoice_date'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'status' => PurchaseInvoice::STATUS_DRAFT,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $line) {
                $this->applyDirectLine($invoice, $line);
            }

            $this->rollupTotals($invoice->id);

            return $this->repo->findById($invoice->id);
        });
    }

    // Billing against already-QC-accepted GRN lines — reserves billed_qty on the
    // referenced grn_items, bounded by accepted_qty (never bill rejected quantity).
    public function createFromGrn(array $data)
    {
        return DB::transaction(function () use ($data) {
            $firstGrnItem = GrnItem::with('grn')->findOrFail($data['items'][0]['grn_item_id']);
            $grn = $firstGrnItem->grn;

            $invoice = $this->repo->create([
                'supplier_id' => $grn->supplier_id,
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'supplier_invoice_date' => $data['supplier_invoice_date'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'status' => PurchaseInvoice::STATUS_DRAFT,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $line) {
                $lineGrnItem = GrnItem::with('grn')->findOrFail($line['grn_item_id']);

                if ((int) $lineGrnItem->grn->supplier_id !== (int) $grn->supplier_id) {
                    throw ValidationException::withMessages([
                        'grn_item_id' => 'All invoice lines must belong to GRNs for the same supplier.',
                    ]);
                }

                $this->applyGrnLine($invoice, $line);
            }

            $this->rollupTotals($invoice->id);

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

    public function post(int $id)
    {
        $invoice = $this->repo->findById($id);

        if ($invoice->status !== PurchaseInvoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Only a draft purchase invoice can be posted.',
            ]);
        }

        $invoice->update(['status' => PurchaseInvoice::STATUS_POSTED, 'updated_by' => Auth::id()]);

        return $this->repo->findById($invoice->id);
    }

    public function updateInvoice(int $id, array $data)
    {
        $invoice = $this->repo->findById($id);

        if ($invoice->status !== PurchaseInvoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A purchase invoice can only be edited while in draft status.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $data) {
            if (array_key_exists('items', $data)) {
                $this->unwindItems($invoice);

                foreach ($data['items'] as $line) {
                    $this->applyItem($invoice, $line);
                }

                $this->rollupTotals($invoice->id);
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

        if ($invoice->status !== PurchaseInvoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A purchase invoice can only be deleted while in draft status.',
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

        if ($invoice->status !== PurchaseInvoice::STATUS_POSTED) {
            throw ValidationException::withMessages([
                'status' => 'Only a posted purchase invoice can be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($invoice) {
            foreach ($invoice->items as $item) {
                $this->reverseItemEffects($item);
            }

            $invoice->update(['status' => PurchaseInvoice::STATUS_CANCELLED, 'updated_by' => Auth::id()]);

            return $this->repo->findById($invoice->id);
        });
    }

    protected function applyItem(PurchaseInvoice $invoice, array $line): PurchaseInvoiceItem
    {
        if (! empty($line['grn_item_id'])) {
            return $this->applyGrnLine($invoice, $line);
        }

        return $this->applyDirectLine($invoice, $line);
    }

    protected function applyGrnLine(PurchaseInvoice $invoice, array $line): PurchaseInvoiceItem
    {
        $grnItem = $this->grnItemRepo->lockById($line['grn_item_id']);

        $unbilled = (float) $grnItem->accepted_qty - (float) $grnItem->billed_qty;
        $qty = (float) $line['qty'];

        if ($qty > $unbilled + 0.001) {
            throw ValidationException::withMessages([
                'qty' => "Billed quantity exceeds the unbilled accepted balance on this GRN line ({$unbilled}).",
            ]);
        }

        $rate = (float) ($line['rate'] ?? $grnItem->rate);
        $useOverride = (float) $rate !== (float) $grnItem->rate;

        $gross = $qty * $rate;
        $discountPercent = (float) ($line['discount_percent'] ?? 0);
        $discountAmount = round($gross * $discountPercent / 100, 4);

        $taxable = $gross - $discountAmount;
        $taxPercent = (float) ($line['tax_percent'] ?? 0);
        $taxAmount = round($taxable * $taxPercent / 100, 4);

        $invoiceItem = $this->itemRepo->create([
            'purchase_invoice_id' => $invoice->id,
            'grn_item_id' => $grnItem->id,
            'item_id' => $grnItem->item_id,
            'uom_id' => $line['uom_id'] ?? $grnItem->item?->uom_id,
            'qty' => $qty,
            'rate' => $rate,
            'grn_rate' => $useOverride ? $grnItem->rate : null,
            'discount_percent' => $discountPercent,
            'discount_amount' => round($discountAmount, 4),
            'tax_percent' => $taxPercent,
            'tax_amount' => round($taxAmount, 4),
            'line_total' => round($taxable + $taxAmount, 4),
            'item_remark' => $line['item_remark'] ?? null,
        ]);

        $this->grnItemRepo->incrementBilled($grnItem->id, $qty);

        return $invoiceItem;
    }

    protected function applyDirectLine(PurchaseInvoice $invoice, array $line): PurchaseInvoiceItem
    {
        $qty = (float) $line['qty'];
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

        return $this->itemRepo->create([
            'purchase_invoice_id' => $invoice->id,
            'grn_item_id' => null,
            'item_id' => $line['item_id'],
            'uom_id' => $line['uom_id'],
            'qty' => $qty,
            'rate' => $rate,
            'grn_rate' => null,
            'discount_percent' => $discountPercent,
            'discount_amount' => round($discountAmount, 4),
            'tax_percent' => $taxPercent,
            'tax_amount' => round($taxAmount, 4),
            'line_total' => round($taxable + $taxAmount, 4),
            'item_remark' => $line['item_remark'] ?? null,
        ]);
    }

    protected function reverseItemEffects(PurchaseInvoiceItem $item): void
    {
        if ($item->grn_item_id) {
            $this->grnItemRepo->decrementBilled($item->grn_item_id, (float) $item->qty);
        }
    }

    protected function unwindItems(PurchaseInvoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            $this->reverseItemEffects($item);
            $item->delete();
        }
    }

    protected function rollupTotals(int $invoiceId): void
    {
        $items = PurchaseInvoiceItem::where('purchase_invoice_id', $invoiceId)->get();

        PurchaseInvoice::whereKey($invoiceId)->update([
            'taxable_amount' => round($items->sum(fn ($i) => (float) $i->line_total - (float) $i->tax_amount), 4),
            'tax_amount' => round($items->sum(fn ($i) => (float) $i->tax_amount), 4),
            'net_amount' => round($items->sum(fn ($i) => (float) $i->line_total), 4),
        ]);
    }

    protected function ensureActiveSupplier(int $supplierId): void
    {
        $exists = PartyMaster::where('id', $supplierId)
            ->where('role', 'supplier')
            ->where('status', 1)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier is invalid or inactive.',
            ]);
        }
    }
}

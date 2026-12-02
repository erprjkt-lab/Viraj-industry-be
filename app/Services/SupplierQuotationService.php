<?php

namespace App\Services;

use App\Models\PurchaseEnquiry;
use App\Models\PurchaseEnquiryItem;
use App\Models\PurchaseEnquirySupplier;
use App\Models\SupplierQuotation;
use App\Models\SupplierQuotationItem;
use App\Repositories\PurchaseEnquiryRepository;
use App\Repositories\SupplierQuotationRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierQuotationService
{
    protected SupplierQuotationRepository $repo;

    public function __construct(SupplierQuotationRepository $repo)
    {
        $this->repo = $repo;
    }

    public function record(int $purchaseEnquiryId, array $data)
    {
        $enquirySupplier = PurchaseEnquirySupplier::where('purchase_enquiry_id', $purchaseEnquiryId)
            ->where('id', $data['purchase_enquiry_supplier_id'])
            ->first();

        if (! $enquirySupplier) {
            throw ValidationException::withMessages([
                'purchase_enquiry_supplier_id' => 'The selected supplier does not belong to this purchase enquiry.',
            ]);
        }

        // One active quotation per supplier per enquiry — otherwise a resubmission
        // (typo fix, revised rates) creates a second row and nothing downstream
        // (PO creation, comparison) can tell which one is the "real" one anymore.
        if (SupplierQuotation::where('purchase_enquiry_supplier_id', $enquirySupplier->id)->exists()) {
            throw ValidationException::withMessages([
                'purchase_enquiry_supplier_id' => 'A quotation has already been recorded for this supplier on this enquiry. Use update instead of recording a new one.',
            ]);
        }

        $this->assertItemsBelongToEnquiry($purchaseEnquiryId, $data['items']);

        $items = $this->prepareItems($data['items']);
        $totalAmount = collect($items)->sum('line_total') + (float) ($data['freight_amount'] ?? 0) + (float) ($data['other_charges'] ?? 0);

        $header = [
            'purchase_enquiry_id' => $purchaseEnquiryId,
            'purchase_enquiry_supplier_id' => $enquirySupplier->id,
            'quotation_number' => $data['quotation_number'] ?? $this->repo->nextQuotationNumber(),
            'quotation_date' => $data['quotation_date'],
            'valid_until' => $data['valid_until'] ?? null,
            'currency_id' => $data['currency_id'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'delivery_terms' => $data['delivery_terms'] ?? null,
            'freight_amount' => $data['freight_amount'] ?? 0,
            'other_charges' => $data['other_charges'] ?? 0,
            'total_amount' => round($totalAmount, 4),
            'status' => SupplierQuotation::STATUS_RECEIVED,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return DB::transaction(function () use ($header, $items, $enquirySupplier) {
            $supplierQuotation = $this->repo->create($header, $items);

            $enquirySupplier->update([
                'supplier_status' => PurchaseEnquirySupplier::STATUS_RESPONDED,
                'response_received_at' => now(),
                'updated_by' => Auth::id(),
            ]);

            $this->refreshEnquiryResponseStatus($enquirySupplier->purchase_enquiry_id);

            return $supplierQuotation;
        });
    }

    protected function refreshEnquiryResponseStatus(int $purchaseEnquiryId): void
    {
        $purchaseEnquiry = PurchaseEnquiry::with('suppliers')->find($purchaseEnquiryId);

        if (! $purchaseEnquiry || $purchaseEnquiry->status !== PurchaseEnquiry::STATUS_SENT
            && $purchaseEnquiry->status !== PurchaseEnquiry::STATUS_PARTIALLY_RESPONDED) {
            return;
        }

        $awaiting = [PurchaseEnquirySupplier::STATUS_PENDING, PurchaseEnquirySupplier::STATUS_SENT];
        $stillAwaiting = $purchaseEnquiry->suppliers->contains(fn ($s) => in_array($s->supplier_status, $awaiting, true));

        $purchaseEnquiry->update([
            'status' => $stillAwaiting ? PurchaseEnquiry::STATUS_PARTIALLY_RESPONDED : PurchaseEnquiry::STATUS_RESPONDED,
        ]);
    }

    public function getByEnquiry(int $purchaseEnquiryId)
    {
        return $this->repo->findByEnquiry($purchaseEnquiryId);
    }

    public function getById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function update(int $id, array $data)
    {
        $supplierQuotation = $this->repo->findById($id);
        $purchaseEnquiry = PurchaseEnquiry::findOrFail($supplierQuotation->purchase_enquiry_id);

        if (in_array($purchaseEnquiry->status, PurchaseEnquiry::LOCKED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Quotations cannot be edited once a supplier has been selected.',
            ]);
        }

        // Which supplier/enquiry a quotation belongs to is its identity, not an
        // editable field — allowing it to change here is how the one-quotation
        // -per-supplier rule in record() got silently bypassed (re-point an
        // existing quotation at a supplier that already has one of its own).
        // Fix the enquiry/supplier by deleting and re-recording instead.
        if (array_key_exists('purchase_enquiry_supplier_id', $data)
            && (int) $data['purchase_enquiry_supplier_id'] !== (int) $supplierQuotation->purchase_enquiry_supplier_id) {
            throw ValidationException::withMessages([
                'purchase_enquiry_supplier_id' => 'A quotation\'s supplier cannot be changed after it is recorded.',
            ]);
        }

        unset($data['purchase_enquiry_supplier_id']);

        $items = null;

        if (array_key_exists('items', $data)) {
            $this->assertItemsBelongToEnquiry($supplierQuotation->purchase_enquiry_id, $data['items']);
            $items = $this->prepareItems($data['items']);
            $lineTotal = collect($items)->sum('line_total');
        }

        // Recompute whenever items, freight, or other_charges changes — not just
        // when items are present — otherwise a freight/other_charges-only update
        // leaves total_amount stale against the quotation's real line items.
        if ($items !== null || array_key_exists('freight_amount', $data) || array_key_exists('other_charges', $data)) {
            $lineTotal ??= (float) $supplierQuotation->items->sum('line_total');

            $data['total_amount'] = round(
                $lineTotal
                    + (float) ($data['freight_amount'] ?? $supplierQuotation->freight_amount)
                    + (float) ($data['other_charges'] ?? $supplierQuotation->other_charges),
                4
            );
        }

        unset($data['items']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function compare(int $purchaseEnquiryId)
    {
        PurchaseEnquiry::findOrFail($purchaseEnquiryId);

        $quotationItems = SupplierQuotationItem::query()
            ->whereHas('supplierQuotation', fn ($q) => $q->where('purchase_enquiry_id', $purchaseEnquiryId))
            ->with([
                'item',
                'uom',
                'supplierQuotation.purchaseEnquirySupplier.supplier',
                'purchaseEnquiryItem.purchaseRequisitionItem.purchaseRequisition',
            ])
            ->get();

        return $quotationItems
            ->groupBy('purchase_enquiry_item_id')
            ->map(function ($rows, $purchaseEnquiryItemId) {
                $enquiryItem = $rows->first()->purchaseEnquiryItem;

                return [
                    'purchase_enquiry_item_id' => (int) $purchaseEnquiryItemId,
                    'item_id' => $enquiryItem?->item_id,
                    'item_name' => $enquiryItem?->item?->item_name,
                    'source_pr_number' => $enquiryItem?->purchaseRequisitionItem?->purchaseRequisition?->requisition_number,
                    'required_qty' => $enquiryItem?->required_qty,
                    'quotes' => $rows->map(function (SupplierQuotationItem $row) {
                        $quotation = $row->supplierQuotation;
                        $enquirySupplier = $quotation->purchaseEnquirySupplier;

                        return [
                            'supplier_quotation_id' => $quotation->id,
                            'supplier_id' => $enquirySupplier?->supplier_id,
                            'supplier_name' => $enquirySupplier?->supplier?->party_name,
                            'supplier_code' => $enquirySupplier?->supplier?->party_code,
                            'quoted_qty' => $row->quoted_qty,
                            'uom' => $row->uom?->name,
                            'rate' => $row->rate,
                            'discount_percent' => $row->discount_percent,
                            'discount_amount' => $row->discount_amount,
                            'tax_percent' => $row->tax_percent,
                            'tax_amount' => $row->tax_amount,
                            'freight_amount' => $quotation->freight_amount,
                            'other_charges' => $quotation->other_charges,
                            'line_total' => $row->line_total,
                            'delivery_date' => $row->delivery_date?->toDateString(),
                            'valid_until' => $quotation->valid_until?->toDateString(),
                            'payment_terms' => $quotation->payment_terms,
                            'delivery_terms' => $quotation->delivery_terms,
                        ];
                    })->values(),
                ];
            })
            ->values();
    }

    public function selectSupplier(int $purchaseEnquiryId, int $supplierId, int $quotationId, ?string $remarks)
    {
        $purchaseEnquiry = PurchaseEnquiry::with('suppliers')->findOrFail($purchaseEnquiryId);

        if (in_array($purchaseEnquiry->status, PurchaseEnquiry::LOCKED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'A supplier can only be selected for a sent purchase enquiry that has not already had a supplier selected.',
            ]);
        }

        $enquirySupplier = $purchaseEnquiry->suppliers->firstWhere('supplier_id', $supplierId);

        if (! $enquirySupplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier does not belong to this purchase enquiry.',
            ]);
        }

        $quotation = SupplierQuotation::where('id', $quotationId)
            ->where('purchase_enquiry_supplier_id', $enquirySupplier->id)
            ->first();

        if (! $quotation) {
            throw ValidationException::withMessages([
                'quotation_id' => 'The selected quotation does not belong to the selected supplier.',
            ]);
        }

        return DB::transaction(function () use ($purchaseEnquiry, $enquirySupplier, $quotation, $remarks) {
            $purchaseEnquiry->suppliers()->update(['supplier_status' => PurchaseEnquirySupplier::STATUS_NOT_SELECTED]);
            $enquirySupplier->update([
                'supplier_status' => PurchaseEnquirySupplier::STATUS_SELECTED,
                'updated_by' => Auth::id(),
            ]);

            SupplierQuotation::where('purchase_enquiry_id', $purchaseEnquiry->id)
                ->update(['status' => SupplierQuotation::STATUS_NOT_SELECTED]);
            $quotation->update(['status' => SupplierQuotation::STATUS_SELECTED, 'updated_by' => Auth::id()]);

            $purchaseEnquiry->update([
                'status' => PurchaseEnquiry::STATUS_SUPPLIER_SELECTED,
                'remarks' => $remarks ?? $purchaseEnquiry->remarks,
                'updated_by' => Auth::id(),
            ]);

            return $purchaseEnquiry->fresh(PurchaseEnquiryRepository::EAGER_LOADS);
        });
    }

    // Every quoted line must cite a real line from THIS enquiry — otherwise a
    // mis-picked item_id in the UI silently records a quotation line that can
    // never be grouped into quotation-comparison (keyed by purchase_enquiry_item_id)
    // or carried forward into a PO, with no error telling the operator it happened.
    protected function assertItemsBelongToEnquiry(int $purchaseEnquiryId, array $items): void
    {
        $enquiryItemIds = PurchaseEnquiryItem::where('purchase_enquiry_id', $purchaseEnquiryId)->pluck('id');

        foreach ($items as $index => $item) {
            $enquiryItemId = $item['purchase_enquiry_item_id'] ?? null;

            if (! $enquiryItemId || ! $enquiryItemIds->contains((int) $enquiryItemId)) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_enquiry_item_id" => 'This line does not belong to the purchase enquiry being quoted against.',
                ]);
            }
        }
    }

    protected function prepareItems(array $items): array
    {
        return array_map(function (array $item) {
            $qty = (float) $item['quoted_qty'];
            $rate = (float) $item['rate'];
            $gross = $qty * $rate;

            $discountPercent = (float) ($item['discount_percent'] ?? 0);
            $discountAmount = array_key_exists('discount_amount', $item) && $item['discount_amount'] !== null
                ? (float) $item['discount_amount']
                : round($gross * $discountPercent / 100, 4);

            $taxable = $gross - $discountAmount;
            $taxPercent = (float) ($item['tax_percent'] ?? 0);
            $taxAmount = array_key_exists('tax_amount', $item) && $item['tax_amount'] !== null
                ? (float) $item['tax_amount']
                : round($taxable * $taxPercent / 100, 4);

            return [
                'purchase_enquiry_item_id' => $item['purchase_enquiry_item_id'] ?? null,
                'item_id' => $item['item_id'],
                'quoted_qty' => $qty,
                'uom_id' => $item['uom_id'],
                'rate' => $rate,
                'discount_percent' => $discountPercent,
                'discount_amount' => round($discountAmount, 4),
                'tax_percent' => $taxPercent,
                'tax_amount' => round($taxAmount, 4),
                'line_total' => round($taxable + $taxAmount, 4),
                'delivery_date' => $item['delivery_date'] ?? null,
                'remarks' => $item['remarks'] ?? null,
            ];
        }, $items);
    }
}

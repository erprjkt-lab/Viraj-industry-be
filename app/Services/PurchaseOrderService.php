<?php

namespace App\Services;

use App\Models\PartyMaster;
use App\Models\PurchaseEnquiry;
use App\Models\PurchaseEnquirySupplier;
use App\Models\PurchaseOrder;
use App\Models\SupplierQuotation;
use App\Repositories\PurchaseOrderRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    protected PurchaseOrderRepository $repo;

    public function __construct(PurchaseOrderRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createFromEnquiry(int $purchaseEnquiryId, bool $force = false)
    {
        $purchaseEnquiry = PurchaseEnquiry::with('suppliers.supplier')
            ->findOrFail($purchaseEnquiryId);

        $existing = $this->repo->findByEnquiry($purchaseEnquiryId);

        if ($existing && ! $force) {
            throw ValidationException::withMessages([
                'purchase_enquiry_id' => 'A purchase order already exists for this purchase enquiry.',
            ]);
        }

        if (! in_array($purchaseEnquiry->status, [PurchaseEnquiry::STATUS_SUPPLIER_SELECTED, PurchaseEnquiry::STATUS_PO_CREATED], true)) {
            throw ValidationException::withMessages([
                'status' => 'A supplier must be selected before a purchase order can be created.',
            ]);
        }

        $enquirySupplier = $purchaseEnquiry->suppliers
            ->firstWhere('supplier_status', PurchaseEnquirySupplier::STATUS_SELECTED);

        // Explicitly the quotation selectSupplier() marked SELECTED — never the
        // supplier's hasOne-resolved quotation, which picks an arbitrary row
        // (lowest id) when a supplier has more than one quotation on record,
        // regardless of which one was actually chosen.
        $quotation = $enquirySupplier
            ? SupplierQuotation::with('items')
                ->where('purchase_enquiry_supplier_id', $enquirySupplier->id)
                ->where('status', SupplierQuotation::STATUS_SELECTED)
                ->first()
            : null;

        if (! $enquirySupplier || ! $quotation) {
            throw ValidationException::withMessages([
                'quotation' => 'No selected supplier quotation was found for this purchase enquiry.',
            ]);
        }

        $items = $quotation->items->map(fn ($quotationItem) => [
            'supplier_quotation_item_id' => $quotationItem->id,
            'purchase_enquiry_item_id' => $quotationItem->purchase_enquiry_item_id,
            'item_id' => $quotationItem->item_id,
            'ordered_qty' => $quotationItem->quoted_qty,
            'uom_id' => $quotationItem->uom_id,
            'rate' => $quotationItem->rate,
            'discount_percent' => $quotationItem->discount_percent,
            'discount_amount' => $quotationItem->discount_amount,
            'tax_percent' => $quotationItem->tax_percent,
            'tax_amount' => $quotationItem->tax_amount,
            'line_total' => $quotationItem->line_total,
            'delivery_date' => $quotationItem->delivery_date,
            'remarks' => $quotationItem->remarks,
        ])->all();

        $taxableAmount = $quotation->items->sum(fn ($i) => $i->rate * $i->quoted_qty - $i->discount_amount);
        $taxAmount = $quotation->items->sum('tax_amount');
        $netAmount = $taxableAmount + $taxAmount + (float) $quotation->freight_amount + (float) $quotation->other_charges;

        $header = [
            'po_number' => $this->repo->nextPoNumber(),
            'po_date' => now()->toDateString(),
            'supplier_id' => $enquirySupplier->supplier_id,
            'purchase_enquiry_id' => $purchaseEnquiry->id,
            'purchase_enquiry_supplier_id' => $enquirySupplier->id,
            'currency_id' => $quotation->currency_id,
            'payment_terms' => $quotation->payment_terms,
            'delivery_terms' => $quotation->delivery_terms,
            'freight_amount' => $quotation->freight_amount,
            'other_charges' => $quotation->other_charges,
            'taxable_amount' => round($taxableAmount, 4),
            'tax_amount' => round($taxAmount, 4),
            'net_amount' => round($netAmount, 4),
            'status' => PurchaseOrder::STATUS_PENDING_APPROVAL,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return DB::transaction(function () use ($header, $items, $purchaseEnquiry) {
            $purchaseOrder = $this->repo->create($header, $items);

            $purchaseEnquiry->update([
                'status' => PurchaseEnquiry::STATUS_PO_CREATED,
                'updated_by' => Auth::id(),
            ]);

            return $purchaseOrder;
        });
    }

    public function createDirect(array $data)
    {
        $this->ensureActiveSupplier($data['supplier_id']);

        $items = $this->prepareItems($data['items']);

        $taxableAmount = collect($items)->sum(fn ($i) => $i['rate'] * $i['ordered_qty'] - $i['discount_amount']);
        $taxAmount = collect($items)->sum('tax_amount');
        $netAmount = $taxableAmount + $taxAmount + (float) ($data['freight_amount'] ?? 0) + (float) ($data['other_charges'] ?? 0);

        $header = [
            'po_number' => $this->repo->nextPoNumber(),
            'po_date' => $data['po_date'],
            'supplier_id' => $data['supplier_id'],
            'purchase_enquiry_id' => null,
            'purchase_enquiry_supplier_id' => null,
            'currency_id' => $data['currency_id'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'delivery_terms' => $data['delivery_terms'] ?? null,
            'freight_amount' => $data['freight_amount'] ?? 0,
            'other_charges' => $data['other_charges'] ?? 0,
            'taxable_amount' => round($taxableAmount, 4),
            'tax_amount' => round($taxAmount, 4),
            'net_amount' => round($netAmount, 4),
            'status' => PurchaseOrder::STATUS_PENDING_APPROVAL,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return $this->repo->create($header, $items);
    }

    public function getOrders(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getOrderById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateOrder(int $id, array $data)
    {
        $purchaseOrder = $this->repo->findById($id);

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'A purchase order can only be edited while pending approval.',
            ]);
        }

        $items = null;

        if (array_key_exists('items', $data)) {
            $items = $this->prepareItems($data['items']);
        }

        unset($data['items']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function deleteOrder(int $id)
    {
        $purchaseOrder = $this->repo->findById($id);

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'A purchase order can only be deleted while pending approval.',
            ]);
        }

        return $this->repo->delete($id);
    }

    public function approve(int $id)
    {
        $purchaseOrder = $this->repo->findById($id);

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval purchase order can be approved.',
            ]);
        }

        $purchaseOrder->update([
            'status' => PurchaseOrder::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $purchaseOrder->fresh(PurchaseOrderRepository::EAGER_LOADS);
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

    protected function prepareItems(array $items): array
    {
        return array_map(function (array $item) {
            $qty = (float) $item['ordered_qty'];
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
                'item_id' => $item['item_id'],
                'ordered_qty' => $qty,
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

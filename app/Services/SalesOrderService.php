<?php

namespace App\Services;

use App\Models\PartyMaster;
use App\Models\SalesOrder;
use App\Models\SalesQuotation;
use App\Models\SalesQuotationItem;
use App\Repositories\SalesOrderRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesOrderService
{
    protected SalesOrderRepository $repo;

    public function __construct(SalesOrderRepository $repo)
    {
        $this->repo = $repo;
    }

    // Accepted quotation becomes a confirmed order. Rate/discount/tax are
    // snapshotted from the quotation line by default; a caller MAY override
    // `rate` per line, but the quotation's original rate is always kept in
    // `quoted_rate` so a rate change at order stage is never silently lost.
    public function createFromQuotation(int $salesQuotationId, array $data)
    {
        $salesQuotation = SalesQuotation::with('items')->findOrFail($salesQuotationId);

        if ($salesQuotation->status !== SalesQuotation::STATUS_ACCEPTED) {
            throw ValidationException::withMessages([
                'sales_quotation_id' => 'Only an accepted sales quotation can be converted into a sales order.',
            ]);
        }

        if ($this->repo->findByQuotation($salesQuotationId)) {
            throw ValidationException::withMessages([
                'sales_quotation_id' => 'A sales order already exists for this sales quotation.',
            ]);
        }

        $overridesByLineId = collect($data['items'] ?? [])->keyBy('sales_quotation_item_id');

        $items = $salesQuotation->items->map(function (SalesQuotationItem $line) use ($overridesByLineId) {
            $override = $overridesByLineId->get($line->id);
            $rate = $override['rate'] ?? null;
            $useOverride = $rate !== null && (float) $rate !== (float) $line->rate;
            $finalRate = $useOverride ? (float) $rate : (float) $line->rate;

            $gross = (float) $line->qty * $finalRate;
            $discountAmount = (float) $line->discount_amount;
            $taxable = $gross - $discountAmount;
            $taxAmount = $useOverride
                ? round($taxable * (float) $line->tax_percent / 100, 4)
                : (float) $line->tax_amount;

            return [
                'sales_quotation_item_id' => $line->id,
                'item_id' => $line->item_id,
                'uom_id' => $line->uom_id,
                'qty' => $line->qty,
                'rate' => $finalRate,
                'quoted_rate' => $useOverride ? $line->rate : null,
                'discount_percent' => $line->discount_percent,
                'discount_amount' => round($discountAmount, 4),
                'tax_percent' => $line->tax_percent,
                'tax_amount' => round($taxAmount, 4),
                'line_total' => round($taxable + $taxAmount, 4),
                'committed_date' => $override['committed_date'] ?? null,
                'item_remark' => $line->item_remark,
            ];
        })->all();

        $header = [
            'order_number' => $this->repo->nextOrderNumber(),
            'sales_quotation_id' => $salesQuotation->id,
            'party_id' => $salesQuotation->party_id,
            'party_state_code' => $salesQuotation->party_state_code,
            'gstin' => $salesQuotation->gstin,
            'gst_type' => $salesQuotation->gst_type,
            'order_date' => $data['order_date'] ?? now()->toDateString(),
            'customer_po_no' => $data['customer_po_no'] ?? null,
            'customer_po_date' => $data['customer_po_date'] ?? null,
            'status' => SalesOrder::STATUS_DRAFT,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return DB::transaction(function () use ($header, $items, $salesQuotation) {
            $salesOrder = $this->repo->create($header, $items);

            $salesQuotation->update([
                'status' => SalesQuotation::STATUS_COMPLETE,
                'updated_by' => Auth::id(),
            ]);

            return $salesOrder;
        });
    }

    public function createDirect(array $data)
    {
        $this->ensureActiveCustomer($data['party_id']);

        $items = $this->prepareItems($data['items']);

        $header = [
            'order_number' => $this->repo->nextOrderNumber(),
            'sales_quotation_id' => null,
            'party_id' => $data['party_id'],
            'party_state_code' => $data['party_state_code'] ?? null,
            'gstin' => $data['gstin'] ?? null,
            'gst_type' => $data['gst_type'] ?? null,
            'order_date' => $data['order_date'],
            'customer_po_no' => $data['customer_po_no'] ?? null,
            'customer_po_date' => $data['customer_po_date'] ?? null,
            'status' => SalesOrder::STATUS_DRAFT,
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
        $salesOrder = $this->repo->findById($id);

        if ($salesOrder->status !== SalesOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A sales order can only be edited while in draft status.',
            ]);
        }

        $items = array_key_exists('items', $data) ? $this->prepareItems($data['items']) : null;

        unset($data['items']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function deleteOrder(int $id)
    {
        $salesOrder = $this->repo->findById($id);

        if ($salesOrder->status !== SalesOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A sales order can only be deleted while in draft status.',
            ]);
        }

        return $this->repo->delete($id);
    }

    public function approve(int $id)
    {
        $salesOrder = $this->repo->findById($id);

        if ($salesOrder->status !== SalesOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Only a draft sales order can be approved.',
            ]);
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_CONFIRMED,
            'approved_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $salesOrder->fresh(SalesOrderRepository::EAGER_LOADS);
    }

    public function cancel(int $id, ?string $reason)
    {
        $salesOrder = $this->repo->findById($id);

        if (in_array($salesOrder->status, [SalesOrder::STATUS_CLOSED, SalesOrder::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'status' => 'This sales order cannot be cancelled.',
            ]);
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_CANCELLED,
            'remarks' => $reason ?? $salesOrder->remarks,
            'updated_by' => Auth::id(),
        ]);

        return $salesOrder->fresh(SalesOrderRepository::EAGER_LOADS);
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

    protected function prepareItems(array $items): array
    {
        return array_map(function (array $item) {
            $qty = (float) $item['qty'];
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
                'sales_quotation_item_id' => null,
                'item_id' => $item['item_id'],
                'uom_id' => $item['uom_id'],
                'qty' => $qty,
                'rate' => $rate,
                'quoted_rate' => null,
                'discount_percent' => $discountPercent,
                'discount_amount' => round($discountAmount, 4),
                'tax_percent' => $taxPercent,
                'tax_amount' => round($taxAmount, 4),
                'line_total' => round($taxable + $taxAmount, 4),
                'committed_date' => $item['committed_date'] ?? null,
                'item_remark' => $item['item_remark'] ?? null,
            ];
        }, $items);
    }
}

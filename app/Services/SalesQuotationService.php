<?php

namespace App\Services;

use App\Models\PartyMaster;
use App\Models\SalesEnquiry;
use App\Models\SalesEnquiryItem;
use App\Models\SalesQuotation;
use App\Repositories\SalesQuotationRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesQuotationService
{
    protected SalesQuotationRepository $repo;

    public function __construct(
        protected SalesEnquiryService $salesEnquiryService,
        SalesQuotationRepository $repo,
    ) {
        $this->repo = $repo;
    }

    public function create(array $data)
    {
        $salesEnquiry = null;

        if (! empty($data['sales_enquiry_id'])) {
            $salesEnquiry = SalesEnquiry::findOrFail($data['sales_enquiry_id']);

            if ($salesEnquiry->status === SalesEnquiry::STATUS_CLOSED) {
                throw ValidationException::withMessages([
                    'sales_enquiry_id' => 'This sales enquiry is closed and can no longer be quoted.',
                ]);
            }
        }

        $partyId = $data['party_id'] ?? $salesEnquiry?->party_id;
        $this->ensureActiveCustomer($partyId);

        $items = $this->prepareItems($data['items'], $data['sales_enquiry_id'] ?? null);

        $header = [
            'quotation_number' => $this->repo->nextQuotationNumber(),
            'sales_enquiry_id' => $data['sales_enquiry_id'] ?? null,
            'party_id' => $partyId,
            'party_state_code' => $data['party_state_code'] ?? null,
            'gstin' => $data['gstin'] ?? null,
            'gst_type' => $data['gst_type'] ?? null,
            'quotation_date' => $data['quotation_date'],
            'valid_until' => $data['valid_until'] ?? null,
            'revision_no' => 1,
            'previous_quotation_id' => null,
            'status' => SalesQuotation::STATUS_SENT,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return DB::transaction(function () use ($header, $items, $data) {
            $salesQuotation = $this->repo->create($header, $items);

            if (! empty($data['sales_enquiry_id'])) {
                $this->salesEnquiryService->markQuoted($data['sales_enquiry_id']);
            }

            return $salesQuotation;
        });
    }

    public function getByEnquiry(int $salesEnquiryId)
    {
        return $this->repo->findByEnquiry($salesEnquiryId);
    }

    public function getQuotations(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function update(int $id, array $data)
    {
        $salesQuotation = $this->repo->findById($id);

        if (in_array($salesQuotation->status, SalesQuotation::LOCKED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'This sales quotation can no longer be edited.',
            ]);
        }

        if (array_key_exists('party_id', $data)) {
            $this->ensureActiveCustomer($data['party_id']);
        }

        $items = array_key_exists('items', $data)
            ? $this->prepareItems($data['items'], $salesQuotation->sales_enquiry_id)
            : null;

        unset($data['items']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function delete(int $id)
    {
        $salesQuotation = $this->repo->findById($id);

        if ($salesQuotation->status !== SalesQuotation::STATUS_SENT) {
            throw ValidationException::withMessages([
                'status' => 'A sales quotation can only be deleted while still in Sent status.',
            ]);
        }

        return $this->repo->delete($id);
    }

    public function accept(int $id)
    {
        $salesQuotation = $this->repo->findById($id);

        if ($salesQuotation->status !== SalesQuotation::STATUS_SENT) {
            throw ValidationException::withMessages([
                'status' => 'Only a sent sales quotation can be accepted.',
            ]);
        }

        $salesQuotation->update(['status' => SalesQuotation::STATUS_ACCEPTED, 'updated_by' => Auth::id()]);

        return $salesQuotation->fresh(SalesQuotationRepository::EAGER_LOADS);
    }

    public function reject(int $id, ?string $reason)
    {
        $salesQuotation = $this->repo->findById($id);

        if ($salesQuotation->status !== SalesQuotation::STATUS_SENT) {
            throw ValidationException::withMessages([
                'status' => 'Only a sent sales quotation can be rejected.',
            ]);
        }

        $salesQuotation->update([
            'status' => SalesQuotation::STATUS_REJECTED,
            'remarks' => $reason ?? $salesQuotation->remarks,
            'updated_by' => Auth::id(),
        ]);

        return $salesQuotation->fresh(SalesQuotationRepository::EAGER_LOADS);
    }

    // A customer coming back with new terms doesn't edit history — it creates
    // a new quotation row (revision_no + 1) linked back via previous_quotation_id,
    // and freezes the old one as REVISED so it stops showing up as actionable.
    public function revise(int $id)
    {
        $original = $this->repo->findById($id);

        if (in_array($original->status, [SalesQuotation::STATUS_ACCEPTED, SalesQuotation::STATUS_REVISED], true)) {
            throw ValidationException::withMessages([
                'status' => 'This sales quotation cannot be revised.',
            ]);
        }

        return DB::transaction(function () use ($original) {
            $items = $original->items->map(fn ($item) => [
                'sales_enquiry_item_id' => $item->sales_enquiry_item_id,
                'item_id' => $item->item_id,
                'uom_id' => $item->uom_id,
                'qty' => $item->qty,
                'rate' => $item->rate,
                'tool_cost' => $item->tool_cost,
                'gauge_cost' => $item->gauge_cost,
                'sample_cost' => $item->sample_cost,
                'discount_percent' => $item->discount_percent,
                'discount_amount' => $item->discount_amount,
                'tax_percent' => $item->tax_percent,
                'tax_amount' => $item->tax_amount,
                'line_total' => $item->line_total,
                'delivery_time' => $item->delivery_time,
                'drawing_rev_no' => $item->drawing_rev_no,
                'item_remark' => $item->item_remark,
            ])->all();

            $header = [
                'quotation_number' => $this->repo->nextQuotationNumber(),
                'sales_enquiry_id' => $original->sales_enquiry_id,
                'party_id' => $original->party_id,
                'party_state_code' => $original->party_state_code,
                'gstin' => $original->gstin,
                'gst_type' => $original->gst_type,
                'quotation_date' => now()->toDateString(),
                'valid_until' => $original->valid_until,
                'revision_no' => $original->revision_no + 1,
                'previous_quotation_id' => $original->id,
                'status' => SalesQuotation::STATUS_SENT,
                'remarks' => $original->remarks,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ];

            $revised = $this->repo->create($header, $items);

            $original->update(['status' => SalesQuotation::STATUS_REVISED, 'updated_by' => Auth::id()]);

            return $revised;
        });
    }

    protected function ensureActiveCustomer(?int $partyId): void
    {
        if (! $partyId) {
            throw ValidationException::withMessages([
                'party_id' => 'A customer is required.',
            ]);
        }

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

    protected function prepareItems(array $items, ?int $salesEnquiryId): array
    {
        return array_map(function (array $item) use ($salesEnquiryId) {
            if (! empty($item['sales_enquiry_item_id'])) {
                $enquiryItem = SalesEnquiryItem::find($item['sales_enquiry_item_id']);

                if (! $enquiryItem || $enquiryItem->sales_enquiry_id !== $salesEnquiryId) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more items do not belong to the referenced sales enquiry.',
                    ]);
                }
            }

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
                'sales_enquiry_item_id' => $item['sales_enquiry_item_id'] ?? null,
                'item_id' => $item['item_id'],
                'uom_id' => $item['uom_id'],
                'qty' => $qty,
                'rate' => $rate,
                'tool_cost' => $item['tool_cost'] ?? null,
                'gauge_cost' => $item['gauge_cost'] ?? null,
                'sample_cost' => $item['sample_cost'] ?? null,
                'discount_percent' => $discountPercent,
                'discount_amount' => round($discountAmount, 4),
                'tax_percent' => $taxPercent,
                'tax_amount' => round($taxAmount, 4),
                'line_total' => round($taxable + $taxAmount, 4),
                'delivery_time' => $item['delivery_time'] ?? null,
                'drawing_rev_no' => $item['drawing_rev_no'] ?? null,
                'item_remark' => $item['item_remark'] ?? null,
            ];
        }, $items);
    }
}

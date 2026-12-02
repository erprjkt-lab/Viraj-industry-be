<?php

namespace App\Services;

use App\Models\PartyMaster;
use App\Models\SalesEnquiry;
use App\Models\SalesEnquiryItem;
use App\Repositories\SalesEnquiryRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SalesEnquiryService
{
    protected SalesEnquiryRepository $repo;

    public function __construct(SalesEnquiryRepository $repo)
    {
        $this->repo = $repo;
    }

    public function create(array $data)
    {
        $this->ensureActiveCustomer($data['party_id']);

        $items = $this->prepareItems($data['items']);

        $header = [
            'enquiry_number' => $this->repo->nextEnquiryNumber(),
            'enquiry_date' => $data['enquiry_date'],
            'party_id' => $data['party_id'],
            'ref_by' => $data['ref_by'] ?? null,
            'ref_no' => $data['ref_no'] ?? null,
            'status' => SalesEnquiry::STATUS_OPEN,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return $this->repo->create($header, $items);
    }

    public function getEnquiries(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getEnquiryById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateEnquiry(int $id, array $data)
    {
        $salesEnquiry = $this->repo->findById($id);

        if ($salesEnquiry->status === SalesEnquiry::STATUS_CLOSED) {
            throw ValidationException::withMessages([
                'status' => 'This sales enquiry can no longer be edited.',
            ]);
        }

        $isOpen = $salesEnquiry->status === SalesEnquiry::STATUS_OPEN;

        if (! $isOpen && array_key_exists('items', $data)) {
            throw ValidationException::withMessages([
                'items' => 'Items cannot be changed once the enquiry has been quoted.',
            ]);
        }

        if (array_key_exists('party_id', $data)) {
            $this->ensureActiveCustomer($data['party_id']);
        }

        $items = ($isOpen && array_key_exists('items', $data)) ? $this->prepareItems($data['items']) : null;

        unset($data['items']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function deleteEnquiry(int $id)
    {
        $salesEnquiry = $this->repo->findById($id);

        if ($salesEnquiry->status !== SalesEnquiry::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'status' => 'A sales enquiry can only be deleted while open.',
            ]);
        }

        return $this->repo->delete($id);
    }

    public function close(int $id)
    {
        $salesEnquiry = $this->repo->findById($id);

        if ($salesEnquiry->status === SalesEnquiry::STATUS_CLOSED) {
            throw ValidationException::withMessages([
                'status' => 'This sales enquiry is already closed.',
            ]);
        }

        $salesEnquiry->update([
            'status' => SalesEnquiry::STATUS_CLOSED,
            'updated_by' => Auth::id(),
        ]);

        return $salesEnquiry->fresh(SalesEnquiryRepository::EAGER_LOADS);
    }

    // Called by SalesQuotationService when a quotation is raised off this
    // enquiry — the enquiry stays visible/editable-by-nobody but tracked as
    // QUOTED rather than being force-closed, since more quotations (or
    // revisions) can still be raised against the same enquiry later.
    public function markQuoted(int $id): void
    {
        $salesEnquiry = $this->repo->findById($id);

        if ($salesEnquiry->status === SalesEnquiry::STATUS_OPEN) {
            $salesEnquiry->update([
                'status' => SalesEnquiry::STATUS_QUOTED,
                'updated_by' => Auth::id(),
            ]);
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

    protected function prepareItems(array $items): array
    {
        return array_map(fn (array $item) => [
            'item_id' => $item['item_id'],
            'uom_id' => $item['uom_id'],
            'qty' => $item['qty'],
            'annual_volume' => $item['annual_volume'] ?? null,
            'drawing_no' => $item['drawing_no'] ?? null,
            'process_route' => $item['process_route'] ?? null,
            'fg_weight' => $item['fg_weight'] ?? null,
            'gross_weight' => $item['gross_weight'] ?? null,
            'drawing_received' => $item['drawing_received'] ?? false,
            'feasible_status' => $item['feasible_status'] ?? SalesEnquiryItem::FEASIBLE_PENDING,
            'item_remark' => $item['item_remark'] ?? null,
            'status' => SalesEnquiryItem::STATUS_OPEN,
        ], $items);
    }
}

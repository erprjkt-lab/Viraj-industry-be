<?php

namespace App\Repositories;

use App\Models\PurchaseRequisition;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class PurchaseRequisitionRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'items.uom', 'items.purchaseEnquiryItems', 'department', 'approvedBy'];

    public function __construct(PurchaseRequisition $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $purchaseRequisition = $this->model->create($headerData);

            $items = array_map(function (array $item) {
                $item['pending_qty'] = $item['required_qty'];

                return $item;
            }, $items);

            $purchaseRequisition->items()->createMany($items);

            return $purchaseRequisition->fresh(self::EAGER_LOADS);
        });
    }

    public function findById(int $id)
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['display_status'])) {
            $this->applyDisplayStatusFilter($query, $filters['display_status']);
        } elseif (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('requisition_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('requisition_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $query->where('requisition_number', 'like', "%{$filters['search']}%");
        }

        if (isset($filters['all_items_enquired']) && $filters['all_items_enquired'] !== '') {
            $this->applyAllItemsEnquiredFilter($query, filter_var($filters['all_items_enquired'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest()->paginate($perPage);
    }

    private function applyAllItemsEnquiredFilter($query, bool $allEnquired): void
    {
        $unenquired = fn ($q) => $q->whereDoesntHave('purchaseEnquiryItems');

        if ($allEnquired) {
            $query->whereDoesntHave('items', $unenquired);
        } else {
            $query->whereHas('items', $unenquired);
        }
    }

    // "Enquiry created" = approved, and every item's pending_qty has been
    // zeroed out by the enquiry flow (see PurchaseEnquiryService::createEnquiry).
    private function applyEnquiryCreatedFilter($query, bool $enquiryCreated): void
    {
        $pending = fn ($q) => $q->where('pending_qty', '>', 0);

        $query->where('status', PurchaseRequisition::STATUS_APPROVED)
            ->whereHas('items');

        if ($enquiryCreated) {
            $query->whereDoesntHave('items', $pending);
        } else {
            $query->whereHas('items', $pending);
        }
    }

    private function applyDisplayStatusFilter($query, string $displayStatus): void
    {
        if ($displayStatus === PurchaseRequisition::DISPLAY_STATUS_ENQUIRY_CREATED) {
            $this->applyEnquiryCreatedFilter($query, true);
        } elseif ($displayStatus === PurchaseRequisition::STATUS_APPROVED) {
            $this->applyEnquiryCreatedFilter($query, false);
        } else {
            $query->where('status', $displayStatus);
        }
    }

    // Tab counts for the PR list (per display_status), honoring the same
    // department/date/search filters as the list but never the status filter itself.
    public function countsByStatus(array $filters): array
    {
        $query = $this->model->query();

        if (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('requisition_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('requisition_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $query->where('requisition_number', 'like', "%{$filters['search']}%");
        }

        $counts = (clone $query)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (PurchaseRequisition::STATUSES as $status) {
            $result[strtolower($status)] = (int) ($counts[$status] ?? 0);
        }
        $result['all'] = (int) $counts->sum();

        $enquiryCreatedQuery = clone $query;
        $this->applyEnquiryCreatedFilter($enquiryCreatedQuery, true);
        $enquiryCreatedCount = (int) $enquiryCreatedQuery->count();

        $result[strtolower(PurchaseRequisition::DISPLAY_STATUS_ENQUIRY_CREATED)] = $enquiryCreatedCount;
        $result[strtolower(PurchaseRequisition::STATUS_APPROVED)] = max(0, $result[strtolower(PurchaseRequisition::STATUS_APPROVED)] - $enquiryCreatedCount);

        // Deprecated alias kept for FE still reading the old key; same value as enquiry_created.
        $result['all_items_enquired'] = $enquiryCreatedCount;

        return $result;
    }

    public function update(int $id, array $headerData, ?array $items = null)
    {
        return DB::transaction(function () use ($id, $headerData, $items) {
            $purchaseRequisition = $this->findById($id);
            $purchaseRequisition->update($headerData);

            if ($items !== null) {
                $items = array_map(function (array $item) {
                    $item['pending_qty'] = $item['required_qty'];

                    return $item;
                }, $items);

                $purchaseRequisition->items()->delete();
                $purchaseRequisition->items()->createMany($items);
            }

            return $purchaseRequisition->fresh(self::EAGER_LOADS);
        });
    }

    public function delete(int $id)
    {
        $purchaseRequisition = $this->findById($id);

        return $purchaseRequisition->delete();
    }

    public function nextRequisitionNumber(): string
    {
        return $this->sequences->next('purchase_requisition', 'PR-', 4);
    }
}

<?php

namespace App\Services;

use App\Models\PartyMaster;
use App\Models\PurchaseEnquiry;
use App\Models\PurchaseEnquirySupplier;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Repositories\PurchaseEnquiryRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseEnquiryService
{
    protected PurchaseEnquiryRepository $repo;

    public function __construct(PurchaseEnquiryRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createManual(array $data)
    {
        $items = $this->prepareItems($data['items']);
        $suppliers = $this->prepareSuppliers($data['supplier_ids']);

        $header = [
            'enquiry_number' => $this->repo->nextEnquiryNumber(),
            'enquiry_date' => $data['enquiry_date'],
            'enquiry_due_date' => $data['enquiry_due_date'] ?? null,
            'priority' => $data['priority'] ?? PurchaseEnquiry::PRIORITY_NORMAL,
            'status' => PurchaseEnquiry::STATUS_SENT,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        return $this->repo->create($header, $items, $suppliers);
    }

    public function createFromRequisitions(array $data)
    {
        $purchaseRequisitionIds = array_values(array_unique($data['purchase_requisition_ids']));

        $requisitions = PurchaseRequisition::whereIn('id', $purchaseRequisitionIds)->get();

        if ($requisitions->count() !== count($purchaseRequisitionIds)) {
            throw ValidationException::withMessages([
                'purchase_requisition_ids' => 'One or more purchase requisitions do not exist.',
            ]);
        }

        if ($requisitions->contains(fn (PurchaseRequisition $pr) => $pr->status !== PurchaseRequisition::STATUS_APPROVED)) {
            throw ValidationException::withMessages([
                'purchase_requisition_ids' => 'Only approved purchase requisitions can be used to create an enquiry.',
            ]);
        }

        $pendingItems = PurchaseRequisitionItem::whereIn('purchase_requisition_id', $purchaseRequisitionIds)
            ->where('pending_qty', '>', 0)
            ->get();

        if ($pendingItems->isEmpty()) {
            throw ValidationException::withMessages([
                'purchase_requisition_ids' => 'The selected purchase requisitions have no pending items.',
            ]);
        }

        $suppliers = $this->prepareSuppliers($data['supplier_ids']);

        return DB::transaction(function () use ($data, $pendingItems, $suppliers) {
            $items = $pendingItems->map(fn (PurchaseRequisitionItem $prItem) => [
                'purchase_requisition_item_id' => $prItem->id,
                'item_id' => $prItem->item_id,
                'item_description' => $prItem->item_description,
                'required_qty' => $prItem->pending_qty,
                'uom_id' => $prItem->uom_id,
                'required_date' => $prItem->required_date,
            ])->all();

            $header = [
                'enquiry_number' => $this->repo->nextEnquiryNumber(),
                'enquiry_date' => $data['enquiry_date'] ?? now()->toDateString(),
                'enquiry_due_date' => $data['enquiry_due_date'] ?? null,
                'priority' => $data['priority'] ?? PurchaseEnquiry::PRIORITY_NORMAL,
                'status' => PurchaseEnquiry::STATUS_SENT,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ];

            $purchaseEnquiry = $this->repo->create($header, $items, $suppliers);

            PurchaseRequisitionItem::whereIn('id', $pendingItems->pluck('id'))->update(['pending_qty' => 0]);

            return $purchaseEnquiry;
        });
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
        $purchaseEnquiry = $this->repo->findById($id);

        if (in_array($purchaseEnquiry->status, PurchaseEnquiry::LOCKED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'This purchase enquiry can no longer be edited.',
            ]);
        }

        $itemsEditable = in_array($purchaseEnquiry->status, PurchaseEnquiry::EDITABLE_STATUSES, true);

        if (! $itemsEditable && (array_key_exists('items', $data) || array_key_exists('supplier_ids', $data))) {
            throw ValidationException::withMessages([
                'items' => 'Items and suppliers cannot be changed once the enquiry has moved past Sent.',
            ]);
        }

        $items = ($itemsEditable && array_key_exists('items', $data)) ? $this->prepareItems($data['items']) : null;
        $suppliers = ($itemsEditable && array_key_exists('supplier_ids', $data)) ? $this->prepareSuppliers($data['supplier_ids']) : null;

        unset($data['items'], $data['supplier_ids']);
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items, $suppliers);
    }

    public function deleteEnquiry(int $id)
    {
        $purchaseEnquiry = $this->repo->findById($id);

        if ($purchaseEnquiry->status !== PurchaseEnquiry::STATUS_SENT) {
            throw ValidationException::withMessages([
                'status' => 'A purchase enquiry can only be deleted while still in Sent status.',
            ]);
        }

        return $this->repo->delete($id);
    }

    public function cancel(int $id, string $reason)
    {
        $purchaseEnquiry = $this->repo->findById($id);

        if (in_array($purchaseEnquiry->status, [PurchaseEnquiry::STATUS_PO_CREATED, PurchaseEnquiry::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'status' => 'This purchase enquiry cannot be cancelled.',
            ]);
        }

        $purchaseEnquiry->update([
            'status' => PurchaseEnquiry::STATUS_CANCELLED,
            'remarks' => $reason,
            'updated_by' => Auth::id(),
        ]);

        return $purchaseEnquiry->fresh(PurchaseEnquiryRepository::EAGER_LOADS);
    }

    protected function prepareItems(array $items): array
    {
        return array_map(function (array $item) {
            if (! empty($item['purchase_requisition_item_id'])) {
                $prItem = PurchaseRequisitionItem::with('purchaseRequisition')->find($item['purchase_requisition_item_id']);

                if (! $prItem || $prItem->purchaseRequisition->status !== PurchaseRequisition::STATUS_APPROVED) {
                    throw ValidationException::withMessages([
                        'items' => 'Source purchase requisition item must belong to an approved purchase requisition.',
                    ]);
                }
            }

            return [
                'purchase_requisition_item_id' => $item['purchase_requisition_item_id'] ?? null,
                'item_id' => $item['item_id'],
                'item_description' => $item['item_description'] ?? null,
                'required_qty' => $item['required_qty'],
                'uom_id' => $item['uom_id'],
                'required_date' => $item['required_date'] ?? null,
                'preferred_delivery_date' => $item['preferred_delivery_date'] ?? null,
                'remarks' => $item['remarks'] ?? null,
            ];
        }, $items);
    }

    protected function prepareSuppliers(array $supplierIds): array
    {
        $supplierIds = array_values(array_unique($supplierIds));

        $activeSupplierIds = PartyMaster::where('role', 'supplier')
            ->where('status', 1)
            ->whereIn('id', $supplierIds)
            ->pluck('id')
            ->all();

        $invalid = array_diff($supplierIds, $activeSupplierIds);

        if (! empty($invalid)) {
            throw ValidationException::withMessages([
                'supplier_ids' => 'The following supplier ids are invalid or inactive: ' . implode(', ', $invalid),
            ]);
        }

        return array_map(fn ($supplierId) => [
            'supplier_id' => $supplierId,
            'supplier_status' => PurchaseEnquirySupplier::STATUS_SENT,
            'sent_at' => now(),
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ], $supplierIds);
    }
}

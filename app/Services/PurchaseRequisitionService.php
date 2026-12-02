<?php

namespace App\Services;

use App\Models\PurchaseRequisition;
use App\Repositories\PurchaseRequisitionRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PurchaseRequisitionService
{
    protected PurchaseRequisitionRepository $repo;

    public function __construct(PurchaseRequisitionRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createRequisition(array $data)
    {
        $items = $data['items'];
        unset($data['items']);

        $data['priority'] = $data['priority'] ?? PurchaseRequisition::PRIORITY_NORMAL;
        $data['status'] = PurchaseRequisition::STATUS_PENDING_APPROVAL;
        $data['requisition_number'] = $this->repo->nextRequisitionNumber();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->repo->create($data, $items);
    }

    public function getRequisitions(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getRequisitionCounts(array $filters): array
    {
        return $this->repo->countsByStatus($filters);
    }

    public function getRequisitionById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateRequisition(int $id, array $data)
    {
        $purchaseRequisition = $this->repo->findById($id);

        $this->ensureIsPendingApproval($purchaseRequisition);

        $items = $data['items'] ?? null;
        unset($data['items']);

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function deleteRequisition(int $id)
    {
        $purchaseRequisition = $this->repo->findById($id);

        $this->ensureIsPendingApproval($purchaseRequisition);

        return $this->repo->delete($id);
    }

    public function approve(int $id)
    {
        $purchaseRequisition = $this->repo->findById($id);

        if ($purchaseRequisition->status !== PurchaseRequisition::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval purchase requisition can be approved.',
            ]);
        }

        $purchaseRequisition->update([
            'status' => PurchaseRequisition::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'updated_by' => Auth::id(),
        ]);

        return $purchaseRequisition->fresh(['items', 'department', 'approvedBy']);
    }

    public function reject(int $id, ?string $remarks = null)
    {
        $purchaseRequisition = $this->repo->findById($id);

        if ($purchaseRequisition->status !== PurchaseRequisition::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval purchase requisition can be rejected.',
            ]);
        }

        $purchaseRequisition->update([
            'status' => PurchaseRequisition::STATUS_REJECTED,
            'remarks' => $remarks ?? $purchaseRequisition->remarks,
            'updated_by' => Auth::id(),
        ]);

        return $purchaseRequisition->fresh(['items', 'department', 'approvedBy']);
    }

    public function close(int $id)
    {
        $purchaseRequisition = $this->repo->findById($id);

        if ($purchaseRequisition->status !== PurchaseRequisition::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Only an approved purchase requisition can be closed.',
            ]);
        }

        $purchaseRequisition->update([
            'status' => PurchaseRequisition::STATUS_CLOSED,
            'updated_by' => Auth::id(),
        ]);

        return $purchaseRequisition->fresh(['items', 'department', 'approvedBy']);
    }

    public function cancel(int $id, ?string $remarks = null)
    {
        $purchaseRequisition = $this->repo->findById($id);

        if (! in_array($purchaseRequisition->status, [
            PurchaseRequisition::STATUS_PENDING_APPROVAL,
            PurchaseRequisition::STATUS_APPROVED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval or approved purchase requisition can be cancelled.',
            ]);
        }

        $purchaseRequisition->update([
            'status' => PurchaseRequisition::STATUS_CANCELLED,
            'remarks' => $remarks ?? $purchaseRequisition->remarks,
            'updated_by' => Auth::id(),
        ]);

        return $purchaseRequisition->fresh(['items', 'department', 'approvedBy']);
    }

    protected function ensureIsPendingApproval(PurchaseRequisition $purchaseRequisition): void
    {
        if ($purchaseRequisition->status !== PurchaseRequisition::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'A purchase requisition can only be edited or deleted while pending approval.',
            ]);
        }
    }
}

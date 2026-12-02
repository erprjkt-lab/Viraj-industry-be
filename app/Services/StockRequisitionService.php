<?php

namespace App\Services;

use App\Models\StockRequisition;
use App\Repositories\StockRequisitionRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StockRequisitionService
{
    protected StockRequisitionRepository $repo;

    public function __construct(StockRequisitionRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createRequisition(array $data)
    {
        $items = $data['items'];
        unset($data['items']);

        $data['priority'] = $data['priority'] ?? StockRequisition::PRIORITY_NORMAL;
        $data['status'] = StockRequisition::STATUS_PENDING_APPROVAL;
        $data['requisition_number'] = $this->repo->nextRequisitionNumber();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->repo->create($data, $items);
    }

    public function getRequisitions(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getRequisitionById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateRequisition(int $id, array $data)
    {
        $stockRequisition = $this->repo->findById($id);

        $this->ensureIsPendingApproval($stockRequisition);

        $items = $data['items'] ?? null;
        unset($data['items']);

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $items);
    }

    public function deleteRequisition(int $id)
    {
        $stockRequisition = $this->repo->findById($id);

        $this->ensureIsPendingApproval($stockRequisition);

        return $this->repo->delete($id);
    }

    public function approve(int $id)
    {
        $stockRequisition = $this->repo->findById($id);

        if ($stockRequisition->status !== StockRequisition::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval stock requisition can be approved.',
            ]);
        }

        $stockRequisition->update([
            'status' => StockRequisition::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'updated_by' => Auth::id(),
        ]);

        return $stockRequisition->fresh(StockRequisitionRepository::EAGER_LOADS);
    }

    public function reject(int $id, ?string $remarks = null)
    {
        $stockRequisition = $this->repo->findById($id);

        if ($stockRequisition->status !== StockRequisition::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval stock requisition can be rejected.',
            ]);
        }

        $stockRequisition->update([
            'status' => StockRequisition::STATUS_REJECTED,
            'remarks' => $remarks ?? $stockRequisition->remarks,
            'updated_by' => Auth::id(),
        ]);

        return $stockRequisition->fresh(StockRequisitionRepository::EAGER_LOADS);
    }

    public function close(int $id)
    {
        $stockRequisition = $this->repo->findById($id);

        if ($stockRequisition->status !== StockRequisition::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Only an approved stock requisition can be closed.',
            ]);
        }

        $stockRequisition->update([
            'status' => StockRequisition::STATUS_CLOSED,
            'updated_by' => Auth::id(),
        ]);

        return $stockRequisition->fresh(StockRequisitionRepository::EAGER_LOADS);
    }

    public function cancel(int $id, ?string $remarks = null)
    {
        $stockRequisition = $this->repo->findById($id);

        if (! in_array($stockRequisition->status, [
            StockRequisition::STATUS_PENDING_APPROVAL,
            StockRequisition::STATUS_APPROVED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only a pending-approval or approved stock requisition can be cancelled.',
            ]);
        }

        $stockRequisition->update([
            'status' => StockRequisition::STATUS_CANCELLED,
            'remarks' => $remarks ?? $stockRequisition->remarks,
            'updated_by' => Auth::id(),
        ]);

        return $stockRequisition->fresh(StockRequisitionRepository::EAGER_LOADS);
    }

    protected function ensureIsPendingApproval(StockRequisition $stockRequisition): void
    {
        if ($stockRequisition->status !== StockRequisition::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'A stock requisition can only be edited or deleted while pending approval.',
            ]);
        }
    }
}

<?php

namespace App\Services;

use App\Models\ProductionPlan;
use App\Repositories\ProductionPlanRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProductionPlanService
{
    public function __construct(protected ProductionPlanRepository $repo)
    {
    }

    public function createPlan(array $data): ProductionPlan
    {
        $data['status'] = ProductionPlan::STATUS_DRAFT;
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getPlans(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getPlanById(int $id): ProductionPlan
    {
        return $this->repo->findById($id);
    }

    public function updatePlan(int $id, array $data): ProductionPlan
    {
        $plan = $this->repo->findById($id);

        if ($plan->status !== ProductionPlan::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A production plan can only be edited while in draft status.',
            ]);
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deletePlan(int $id): void
    {
        $plan = $this->repo->findById($id);

        if ($plan->status !== ProductionPlan::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'A production plan can only be deleted while in draft status.',
            ]);
        }

        $this->repo->delete($id);
    }

    public function updateStatus(int $id, int $newStatus): ProductionPlan
    {
        $plan = $this->repo->findById($id);

        if ($newStatus <= $plan->status) {
            throw ValidationException::withMessages([
                'status' => 'A production plan\'s status can only move forward (draft -> planned -> in_progress -> completed).',
            ]);
        }

        return $this->repo->update($id, [
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);
    }
}

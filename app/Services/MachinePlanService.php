<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\MachinePlan;
use App\Repositories\MachinePlanRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class MachinePlanService
{
    public function __construct(protected MachinePlanRepository $repo)
    {
    }

    public function create(int $jobCardId, array $data): MachinePlan
    {
        $jobCard = JobCard::findOrFail($jobCardId);
        $machine = ItemMaster::findOrFail($data['machine_id']);

        if ((int) $machine->item_type !== ItemMaster::TYPE_MACHINE) {
            throw ValidationException::withMessages([
                'machine_id' => 'The selected item is not a machine.',
            ]);
        }

        return $this->repo->create([
            'machine_id' => $machine->id,
            'job_card_id' => $jobCard->id,
            'process_id' => $data['process_id'],
            'sequence_no' => $data['sequence_no'],
            'status' => MachinePlan::STATUS_QUEUED,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);
    }

    public function getForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    public function updateStatus(int $id, int $newStatus): MachinePlan
    {
        $plan = $this->repo->findById($id);

        if ($newStatus <= $plan->status) {
            throw ValidationException::withMessages([
                'status' => 'A machine plan\'s status can only move forward (queued -> running -> done).',
            ]);
        }

        return $this->repo->update($id, [
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);
    }
}

<?php

namespace App\Repositories;

use App\Models\ItemBom;
use App\Models\JobCard;
use App\Models\JobCardBomRequirement;
use Illuminate\Database\QueryException;

class JobCardBomRequirementRepository
{
    protected $model;

    public function __construct(JobCardBomRequirement $model)
    {
        $this->model = $model;
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with('component')
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->get();
    }


    public function hasAnyIssue(int $jobCardId): bool
    {
        return $this->model->where('job_card_id', $jobCardId)
            ->whereHas('issues')
            ->exists();
    }

    public function findOrCreateForComponent(JobCard $jobCard, int $componentItemId, ?int $processId = null): JobCardBomRequirement
    {
        $requirement = $this->model->where('job_card_id', $jobCard->id)
            ->where('component_item_id', $componentItemId)
            ->first();

        if ($requirement) {
            return $requirement;
        }

        $quantityPerUnit = (float) (ItemBom::where('item_id', $jobCard->item_id)
            ->where('component_item_id', $componentItemId)
            ->where('status', 1)
            ->value('quantity_per_unit') ?? 0);

        try {
            return $this->model->create([
                'job_card_id' => $jobCard->id,
                'process_id' => $processId,
                'component_item_id' => $componentItemId,
                'required_qty' => $quantityPerUnit * (float) $jobCard->ordered_qty,
            ]);
        } catch (QueryException $e) {
            // Unique constraint race: another concurrent issue created it first.
            return $this->model->where('job_card_id', $jobCard->id)
                ->where('component_item_id', $componentItemId)
                ->firstOrFail();
        }
    }

    public function incrementIssued(int $requirementId, float $qty): void
    {
        $this->model->whereKey($requirementId)->increment('issued_qty', $qty);
    }

    public function incrementReturned(int $requirementId, float $qty): void
    {
        $this->model->whereKey($requirementId)->increment('returned_qty', $qty);
    }

    public function findForComponent(int $jobCardId, int $componentItemId): ?JobCardBomRequirement
    {
        return $this->model->where('job_card_id', $jobCardId)
            ->where('component_item_id', $componentItemId)
            ->first();
    }
}

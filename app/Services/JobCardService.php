<?php

namespace App\Services;

use App\Models\CuttingJob;
use App\Models\InspectionReport;
use App\Models\JobCard;
use App\Models\JobCardBomRequirement;
use App\Models\JobCardChallanItem;
use App\Models\JobCardChallanRequest;
use App\Models\MachinePlan;
use App\Models\ProcessLog;
use App\Repositories\ItemProcessRouteRepository;
use App\Repositories\JobCardRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobCardService
{
    public function __construct(
        protected JobCardRepository $repo,
        protected ItemProcessRouteRepository $routeRepo
    ) {
    }

    public function createJobCard(array $data)
    {
        $routeSteps = $this->resolveRouteSteps((int) $data['item_id'], $data['route'] ?? null);
        unset($data['route']);

        $data['status'] = JobCard::STATUS_DRAFT;
        $data['manufacturing_route'] = $data['manufacturing_route'] ?? JobCard::ROUTE_STANDARD;
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->repo->create($data, $routeSteps);
    }

    public function getJobCards(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getJobCardById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function cursorJobCards(array $filters)
    {
        return $this->repo->cursor($filters);
    }

    public function updateJobCard(int $id, array $data)
    {
        $jobCard = $this->repo->findById($id);
        $this->assertDraft($jobCard, 'edited');

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteJobCard(int $id)
    {
        return DB::transaction(function () use ($id) {
            // Same row lock as ProcessLogService, so a first production log
            // can't slip in between the checks and the delete.
            $jobCard = JobCard::lockForUpdate()->findOrFail($id);
            $this->assertDraft($jobCard, 'deleted');
            $this->assertNothingLinked($jobCard);

            return $this->repo->delete($id);
        });
    }

    /**
     * A card stays in draft until its first production log, but material can be
     * issued and pieces sent to a vendor before that. Deleting the card then
     * would strand that stock, so it has to be undone first.
     */
    protected function assertNothingLinked(JobCard $jobCard): void
    {
        $onJobCard = fn (string $model) => $model::where('job_card_id', $jobCard->id);

        $blockedBy = match (true) {
            // Fully returned material is settled and doesn't block.
            $onJobCard(JobCardBomRequirement::class)->whereRaw('issued_qty - returned_qty > 0.001')->exists() =>
                'Material is issued to this job card. Return it or delete the material issue first.',
            $onJobCard(JobCardChallanItem::class)->exists() =>
                'This job card has an outsource challan. Delete the challan first.',
            $onJobCard(JobCardChallanRequest::class)->exists() =>
                'This job card has an outsource request. Delete the request first.',
            $onJobCard(ProcessLog::class)->exists() =>
                'This job card has production entries and can no longer be deleted.',
            $onJobCard(InspectionReport::class)->exists() =>
                'This job card has an inspection report and can no longer be deleted.',
            $onJobCard(CuttingJob::class)->exists() =>
                'This job card has a cutting job. Delete the cutting job first.',
            $onJobCard(MachinePlan::class)->exists() =>
                'This job card is on a machine plan and can no longer be deleted.',
            default => null,
        };

        if ($blockedBy) {
            throw ValidationException::withMessages(['job_card_id' => $blockedBy]);
        }
    }

    protected function resolveRouteSteps(int $itemId, ?array $override): array
    {
        if ($override !== null) {
            return collect(array_values($override))->map(fn ($step, $index) => [
                'process_id' => $step['process_id'],
                'sequence_no' => $index + 1,
            ])->all();
        }

        $activeRoute = $this->routeRepo->findActiveByItem($itemId);

        if ($activeRoute->isEmpty()) {
            throw ValidationException::withMessages([
                'item_id' => 'This item has no active process route defined, and no route override was supplied.',
            ]);
        }

        return $activeRoute->values()->map(fn ($step, $index) => [
            'process_id' => $step->process_id,
            'sequence_no' => $index + 1,
        ])->all();
    }

    protected function assertDraft(JobCard $jobCard, string $action): void
    {
        if ($jobCard->status !== JobCard::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "A job card can only be {$action} while in draft status.",
            ]);
        }
    }
}

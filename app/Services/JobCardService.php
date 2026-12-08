<?php

namespace App\Services;

use App\Models\JobCard;
use App\Repositories\ItemProcessRouteRepository;
use App\Repositories\JobCardRepository;
use Illuminate\Support\Facades\Auth;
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
        $jobCard = $this->repo->findById($id);
        $this->assertDraft($jobCard, 'deleted');

        return $this->repo->delete($id);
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

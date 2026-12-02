<?php

namespace App\Repositories;

use App\Models\JobCardAcceptance;

class JobCardAcceptanceRepository
{
    protected $model;

    public function __construct(JobCardAcceptance $model)
    {
        $this->model = $model;
    }

    public function create(array $data): JobCardAcceptance
    {
        $acceptance = $this->model->create($data);

        return $acceptance->fresh(['movement', 'acceptedByEmployee']);
    }

    public function findById(int $id): JobCardAcceptance
    {
        return $this->model->with(['movement', 'acceptedByEmployee'])->findOrFail($id);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    public function sumAcceptedForPair(int $jobCardId, int $fromProcessId, int $toProcessId, ?bool $isRework = null): float
    {
        $query = $this->model
            ->join('job_card_movements', 'job_card_movements.id', '=', 'job_card_acceptances.movement_id')
            ->where('job_card_movements.job_card_id', $jobCardId)
            ->where('job_card_movements.from_process_id', $fromProcessId)
            ->where('job_card_movements.to_process_id', $toProcessId)
            ->whereNull('job_card_acceptances.deleted_at');

        if ($isRework !== null) {
            $query->where('job_card_acceptances.is_rework', $isRework);
        }

        return (float) $query
            ->selectRaw('COALESCE(SUM(job_card_acceptances.accepted_qty + job_card_acceptances.short_qty), 0) as total')
            ->value('total');
    }
}

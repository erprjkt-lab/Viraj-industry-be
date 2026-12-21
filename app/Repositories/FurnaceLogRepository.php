<?php

namespace App\Repositories;

use App\Models\FurnaceLog;
use App\Models\FurnaceLogItem;
use Carbon\CarbonInterface;

class FurnaceLogRepository
{
    protected $model;

    public function __construct(FurnaceLog $model)
    {
        $this->model = $model;
    }

    protected function relations(): array
    {
        return ['supervisor', 'furnace', 'grade', 'preparer', 'reviewer', 'items.item', 'items.lines.item'];
    }

    public function paginate(int $perPage = 15, ?string $search = null, ?int $furnaceId = null, ?string $dateFrom = null, ?string $dateTo = null)
    {
        return $this->model->query()
            ->with($this->relations())
            // A heat's code can sit on any of its item rows, not only the first.
            ->when(! empty($search), fn ($q) => $q->where(fn ($sq) => $sq
                ->whereHas('items', fn ($iq) => $iq->where('heat_code', 'like', "%{$search}%"))
                ->orWhereHas('items.lines', fn ($lq) => $lq->where('heat_code', 'like', "%{$search}%"))))
            ->when(! empty($furnaceId), fn ($q) => $q->where('furnace_id', $furnaceId))
            ->when(! empty($dateFrom), fn ($q) => $q->whereDate('log_date', '>=', $dateFrom))
            ->when(! empty($dateTo), fn ($q) => $q->whereDate('log_date', '<=', $dateTo))
            ->latest('log_date')
            ->latest('id')
            ->paginate($perPage);
    }

    public function findById(int $id)
    {
        return $this->model->with($this->relations())->findOrFail($id);
    }

    public function create(array $data)
    {
        $log = $this->model->create($data);

        return $log->fresh($this->relations());
    }

    public function update(int $id, array $data)
    {
        $log = $this->model->findOrFail($id);
        $log->update($data);

        return $log->fresh($this->relations());
    }

    public function delete(int $id)
    {
        $log = $this->model->findOrFail($id);

        return $log->delete();
    }

    public function lifetimeHeatCount(int $furnaceId): int
    {
        return FurnaceLogItem::whereHas('furnaceLog', fn ($q) => $q->where('furnace_id', $furnaceId))->count();
    }

    /**
     * Heats entered after the given moment. A heat is timed by when its row was
     * saved (created_at), not by the sheet's date: the sheet has no time of its
     * own, so a date comparison counted that morning's heats as "after" a
     * service finished that evening. created_at and completed_at are both UTC,
     * so they compare directly.
     */
    // ponytail: a heat back-entered after a service counts as after it; compare
    // log_date + loading_time (in the factory's timezone) if that starts to matter.
    public function heatCountSince(int $furnaceId, CarbonInterface $since): int
    {
        return FurnaceLogItem::where('created_at', '>', $since)
            ->whereHas('furnaceLog', fn ($q) => $q->where('furnace_id', $furnaceId))
            ->count();
    }
}

<?php

namespace App\Repositories;

use App\Models\FurnaceLog;
use App\Models\FurnaceLogItem;

class FurnaceLogRepository
{
    protected $model;

    public function __construct(FurnaceLog $model)
    {
        $this->model = $model;
    }

    protected function relations(): array
    {
        return ['supervisor', 'furnace', 'grade', 'preparer', 'reviewer', 'items.item'];
    }

    public function paginate(int $perPage = 15, ?string $search = null, ?int $furnaceId = null, ?string $dateFrom = null, ?string $dateTo = null)
    {
        return $this->model->query()
            ->with($this->relations())
            ->when(! empty($search), fn ($q) => $q->whereHas('items', fn ($iq) => $iq->where('heat_code', 'like', "%{$search}%")))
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

    public function heatCountSince(int $furnaceId, string $date): int
    {
        return FurnaceLogItem::whereHas('furnaceLog', fn ($q) => $q->where('furnace_id', $furnaceId)
            ->whereDate('log_date', '>=', $date))
            ->count();
    }
}

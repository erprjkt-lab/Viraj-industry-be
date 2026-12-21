<?php

namespace App\Repositories;

use App\Models\FurnaceLogItem;
use App\Models\FurnaceLogItemLine;

class FurnaceLogItemRepository
{
    protected $model;

    public function __construct(FurnaceLogItem $model)
    {
        $this->model = $model;
    }

    public function findByLog(int $furnaceLogId)
    {
        return $this->model->where('furnace_log_id', $furnaceLogId)->orderBy('sequence_no')->get();
    }

    /**
     * Heats picked for a combined print, with what each printed row needs.
     * A heat whose day log was deleted is left out.
     */
    public function findForPrint(array $ids)
    {
        return $this->model->query()
            ->whereIn('id', $ids)
            ->whereHas('furnaceLog')
            ->with(['item', 'lines.item', 'furnaceLog.furnace'])
            ->get();
    }

    /** Replaces a heat's item rows with these, in order. */
    public function syncLines(int $heatId, array $lines): void
    {
        FurnaceLogItemLine::where('furnace_log_item_id', $heatId)->delete();

        foreach (array_values($lines) as $index => $line) {
            FurnaceLogItemLine::create($line + [
                'furnace_log_item_id' => $heatId,
                'sequence_no' => $index + 1,
            ]);
        }
    }

    public function findById(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh();
    }

    public function update(int $id, array $data)
    {
        $item = $this->findById($id);
        $item->update($data);

        return $item->fresh();
    }

    public function delete(int $id)
    {
        $item = $this->findById($id);

        return $item->delete();
    }
}

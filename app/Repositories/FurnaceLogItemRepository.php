<?php

namespace App\Repositories;

use App\Models\FurnaceLogItem;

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

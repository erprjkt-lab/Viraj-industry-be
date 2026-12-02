<?php

namespace App\Repositories;

use App\Models\GrnItem;
use App\Models\GrnTestReport;

class GrnTestReportRepository
{
    protected $model;

    public function __construct(GrnTestReport $model)
    {
        $this->model = $model;
    }

    public function create(array $data)
    {
        return $this->model->create($data)->fresh();
    }

    public function findById(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function findByGrnItem(int $grnItemId, int $perPage = 15)
    {
        return $this->model->query()
            ->where('grn_item_id', $grnItemId)
            ->latest('id')
            ->paginate($perPage);
    }

    public function findGrnItem(int $id)
    {
        return GrnItem::findOrFail($id);
    }

    public function update(int $id, array $data)
    {
        $report = $this->findById($id);
        $report->update($data);

        return $report->fresh();
    }

    public function delete(int $id)
    {
        return $this->findById($id)->delete();
    }
}
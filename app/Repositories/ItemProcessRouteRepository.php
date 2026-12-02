<?php

namespace App\Repositories;

use App\Models\ItemProcessRoute;
use Illuminate\Support\Facades\DB;

class ItemProcessRouteRepository
{
    protected $model;

    public function __construct(ItemProcessRoute $model)
    {
        $this->model = $model;
    }

    public function findActiveByItem(int $itemId)
    {
        return $this->model->with('process')
            ->where('item_id', $itemId)
            ->where('status', 1)
            ->orderBy('sequence_no')
            ->get();
    }

    public function replaceActiveRoute(int $itemId, array $steps)
    {
        return DB::transaction(function () use ($itemId, $steps) {
            $this->model->where('item_id', $itemId)
                ->where('status', 1)
                ->update(['status' => 0]);

            $this->model->insert($steps);

            return $this->findActiveByItem($itemId);
        });
    }

    public function deactivateRoute(int $itemId)
    {
        return $this->model->where('item_id', $itemId)
            ->where('status', 1)
            ->update(['status' => 0]);
    }
}

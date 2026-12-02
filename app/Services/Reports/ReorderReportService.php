<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReorderReportService
{
    /**
     * Every item/location below reorder level, full list (not capped top-N like the dashboard widget).
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = DB::table('item_stocks')
            ->join('item_master', 'item_master.id', '=', 'item_stocks.item_id')
            ->leftJoin('location_master', 'location_master.id', '=', 'item_stocks.location_id')
            ->whereNotNull('item_master.reorder_level')
            ->where('item_master.reorder_level', '>', 0)
            ->whereColumn('item_stocks.qty', '<', 'item_master.reorder_level')
            ->select([
                'item_stocks.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_stocks.location_id',
                'location_master.name as location_name',
                'item_stocks.qty',
                'item_master.reorder_level',
            ])
            ->orderByRaw('(item_master.reorder_level - item_stocks.qty) DESC');

        if (! empty($filters['item_id'])) {
            $query->where('item_stocks.item_id', (int) $filters['item_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('item_stocks.location_id', (int) $filters['location_id']);
        }

        $page = $query->paginate($perPage);

        $page->getCollection()->transform(fn ($row) => [
            'item_id' => (int) $row->item_id,
            'item_code' => $row->item_code,
            'item_name' => $row->item_name,
            'location_id' => (int) $row->location_id,
            'location_name' => $row->location_name,
            'qty' => (float) $row->qty,
            'reorder_level' => (float) $row->reorder_level,
            'shortfall' => round((float) $row->reorder_level - (float) $row->qty, 3),
        ]);

        return $page;
    }
}

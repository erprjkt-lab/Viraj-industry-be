<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OpeningVsCurrentStockReportService
{
    /**
     * Opening qty (summed from every opening_stock_items row per item/location)
     * vs current qty (item_stocks), real variance — no estimation.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $opening = DB::table('opening_stock_items')
            ->select('item_id', 'location_id', DB::raw('SUM(qty) as opening_qty'))
            ->groupBy('item_id', 'location_id');

        $query = DB::table('item_stocks')
            ->joinSub($opening, 'opening', function ($join) {
                $join->on('opening.item_id', '=', 'item_stocks.item_id')
                    ->on('opening.location_id', '=', 'item_stocks.location_id');
            })
            ->join('item_master', 'item_master.id', '=', 'item_stocks.item_id')
            ->leftJoin('location_master', 'location_master.id', '=', 'item_stocks.location_id')
            ->select([
                'item_stocks.item_id',
                'item_master.item_code',
                'item_master.item_name',
                'item_stocks.location_id',
                'location_master.name as location_name',
                'opening.opening_qty',
                'item_stocks.qty as current_qty',
            ]);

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
            'opening_qty' => (float) $row->opening_qty,
            'current_qty' => (float) $row->current_qty,
            'variance' => round((float) $row->current_qty - (float) $row->opening_qty, 3),
        ]);

        return $page;
    }
}

<?php

namespace App\Services\Reports;

use App\Models\ItemStock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StockValuationReportService
{
    /**
     * Current qty x avg_rate per item/location, straight from item_stocks — no estimates.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = ItemStock::query()
            ->with(['item:id,item_code,item_name', 'location:id,code,name'])
            ->orderByDesc('qty');

        if (! empty($filters['item_id'])) {
            $query->where('item_id', (int) $filters['item_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('location_id', (int) $filters['location_id']);
        }

        $page = $query->paginate($perPage);

        $page->getCollection()->transform(fn (ItemStock $row) => [
            'item_id' => $row->item_id,
            'item_code' => $row->item?->item_code,
            'item_name' => $row->item?->item_name,
            'location_id' => $row->location_id,
            'location_name' => $row->location?->name,
            'batch_no' => $row->batch_no,
            'qty' => (float) $row->qty,
            'avg_rate' => (float) $row->avg_rate,
            'value' => round((float) $row->qty * (float) $row->avg_rate, 2),
        ]);

        return $page;
    }
}

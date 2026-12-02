<?php

namespace App\Services\Reports;

use App\Models\StockTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StockTransferReportService
{
    /**
     * Every stock transfer with its real item lines and total transferred qty.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = StockTransfer::query()
            ->with(['fromLocation:id,code,name', 'toLocation:id,code,name', 'items.item:id,item_code,item_name'])
            ->withSum('items as total_qty', 'qty')
            ->orderByDesc('transfer_date');

        if (! empty($filters['from_location_id'])) {
            $query->where('from_location_id', (int) $filters['from_location_id']);
        }

        if (! empty($filters['to_location_id'])) {
            $query->where('to_location_id', (int) $filters['to_location_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('transfer_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('transfer_date', '<=', $filters['to_date']);
        }

        $page = $query->paginate($perPage);

        $page->getCollection()->transform(fn (StockTransfer $t) => [
            'id' => $t->id,
            'transfer_number' => $t->transfer_number,
            'transfer_date' => $t->transfer_date?->toDateString(),
            'from_location' => $t->fromLocation?->name,
            'to_location' => $t->toLocation?->name,
            'total_qty' => (float) ($t->total_qty ?? 0),
            'line_count' => $t->items->count(),
            'items' => $t->items->map(fn ($i) => [
                'item_code' => $i->item?->item_code,
                'item_name' => $i->item?->item_name,
                'batch_no' => $i->batch_no,
                'qty' => (float) $i->qty,
            ])->all(),
        ]);

        return $page;
    }
}

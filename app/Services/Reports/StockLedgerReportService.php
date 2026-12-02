<?php

namespace App\Services\Reports;

use App\Models\StockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StockLedgerReportService
{
    /**
     * Full stock movement history — every row is a real posted StockMovement,
     * nothing computed or estimated. Filterable, company-wide (no owner concept on stock).
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->baseQuery($filters)->paginate($perPage);
    }

    /**
     * Unpaginated lazy cursor over the same filtered rows, for streaming
     * exports that must not load the whole result set into memory.
     *
     * Eloquent's cursor() cannot be combined with with() eager loading (it
     * can't batch the relation query without materializing the parent set
     * first), so this selects item/location columns via join instead.
     */
    public function cursor(array $filters)
    {
        $query = StockMovement::query()
            ->select([
                'stock_movement.*',
                'item_master.item_code',
                'item_master.item_name',
                'location_master.name as location_name',
            ])
            ->leftJoin('item_master', 'item_master.id', '=', 'stock_movement.item_id')
            ->leftJoin('location_master', 'location_master.id', '=', 'stock_movement.location_id')
            ->orderByDesc('stock_movement.transaction_date')
            ->orderByDesc('stock_movement.id');

        $this->applyFilters($query, $filters, 'stock_movement.');

        return $query->cursor();
    }

    private function baseQuery(array $filters)
    {
        $query = StockMovement::query()
            ->with(['item:id,item_code,item_name', 'location:id,code,name'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        $this->applyFilters($query, $filters);

        return $query;
    }

    private function applyFilters($query, array $filters, string $prefix = ''): void
    {
        if (! empty($filters['item_id'])) {
            $query->where("{$prefix}item_id", (int) $filters['item_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where("{$prefix}location_id", (int) $filters['location_id']);
        }

        if (! empty($filters['transaction_type'])) {
            $query->where("{$prefix}transaction_type", (int) $filters['transaction_type']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate("{$prefix}transaction_date", '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate("{$prefix}transaction_date", '<=', $filters['to_date']);
        }
    }
}

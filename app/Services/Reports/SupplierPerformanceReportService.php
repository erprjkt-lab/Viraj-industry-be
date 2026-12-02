<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SupplierPerformanceReportService
{
    /**
     * Real GRN count and rejection rate per supplier, computed from accepted/rejected
     * qty actually posted on grn_items — not estimated.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = DB::table('grn')
            ->join('party_master', 'party_master.id', '=', 'grn.supplier_id')
            ->leftJoin('grn_items', 'grn_items.grn_id', '=', 'grn.id')
            ->whereNull('grn.deleted_at')
            ->select([
                'grn.supplier_id',
                'party_master.party_name',
                DB::raw('COUNT(DISTINCT grn.id) as grn_count'),
                DB::raw('COALESCE(SUM(grn_items.accepted_qty), 0) as total_accepted_qty'),
                DB::raw('COALESCE(SUM(grn_items.rejected_qty), 0) as total_rejected_qty'),
            ])
            ->groupBy('grn.supplier_id', 'party_master.party_name')
            ->orderByDesc('grn_count');

        if (! empty($filters['from_date'])) {
            $query->whereDate('grn.grn_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('grn.grn_date', '<=', $filters['to_date']);
        }

        $page = $query->paginate($perPage);

        $page->getCollection()->transform(function ($row) {
            $accepted = (float) $row->total_accepted_qty;
            $rejected = (float) $row->total_rejected_qty;
            $total = $accepted + $rejected;

            return [
                'supplier_id' => (int) $row->supplier_id,
                'supplier_name' => $row->party_name,
                'grn_count' => (int) $row->grn_count,
                'total_accepted_qty' => $accepted,
                'total_rejected_qty' => $rejected,
                'rejection_rate_percent' => $total > 0 ? round(($rejected / $total) * 100, 2) : 0.0,
            ];
        });

        return $page;
    }
}

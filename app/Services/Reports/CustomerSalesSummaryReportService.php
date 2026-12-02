<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CustomerSalesSummaryReportService
{
    /**
     * Real net_amount summed per customer from posted sales invoices — no projection.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = DB::table('sales_invoices')
            ->join('party_master', 'party_master.id', '=', 'sales_invoices.party_id')
            ->whereNull('sales_invoices.deleted_at')
            ->select([
                'sales_invoices.party_id',
                'party_master.party_name',
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('SUM(sales_invoices.net_amount) as total_net_amount'),
            ])
            ->groupBy('sales_invoices.party_id', 'party_master.party_name')
            ->orderByDesc('total_net_amount');

        if (! empty($filters['from_date'])) {
            $query->whereDate('sales_invoices.invoice_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('sales_invoices.invoice_date', '<=', $filters['to_date']);
        }

        $page = $query->paginate($perPage);

        $page->getCollection()->transform(fn ($row) => [
            'party_id' => (int) $row->party_id,
            'party_name' => $row->party_name,
            'invoice_count' => (int) $row->invoice_count,
            'total_net_amount' => (float) $row->total_net_amount,
        ]);

        return $page;
    }
}

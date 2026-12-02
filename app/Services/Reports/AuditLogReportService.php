<?php

namespace App\Services\Reports;

use App\Models\Employee;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AuditLogReportService
{
    /**
     * Who created/modified what, built from the real created_by/updated_by + timestamp
     * columns already on each core document table. Covers the main transactional
     * documents (job cards, GRNs, sales orders/invoices, stock transfers, opening
     * stock) — not a literal scan of every table in the schema.
     */
    private const DOCUMENTS = [
        ['table' => 'job_cards', 'type' => 'Job Card', 'number_column' => 'job_card_number'],
        ['table' => 'grn', 'type' => 'GRN', 'number_column' => 'grn_no'],
        ['table' => 'sales_orders', 'type' => 'Sales Order', 'number_column' => 'order_number'],
        ['table' => 'sales_invoices', 'type' => 'Sales Invoice', 'number_column' => 'invoice_number'],
        ['table' => 'stock_transfers', 'type' => 'Stock Transfer', 'number_column' => 'transfer_number'],
        ['table' => 'opening_stocks', 'type' => 'Opening Stock', 'number_column' => 'entry_number'],
    ];

    public function get(array $filters, int $perPage = 20, int $page = 1): LengthAwarePaginator
    {
        $rows = collect();

        foreach (self::DOCUMENTS as $doc) {
            if (! empty($filters['document_type']) && $filters['document_type'] !== $doc['type']) {
                continue;
            }

            $query = DB::table($doc['table'])
                ->select([
                    DB::raw("'{$doc['type']}' as document_type"),
                    'id as document_id',
                    "{$doc['number_column']} as document_number",
                    'created_by',
                    'updated_by',
                    'created_at',
                    'updated_at',
                ]);

            if (! empty($filters['from_date'])) {
                $query->whereDate('created_at', '>=', $filters['from_date']);
            }

            if (! empty($filters['to_date'])) {
                $query->whereDate('created_at', '<=', $filters['to_date']);
            }

            $rows = $rows->concat($query->get());
        }

        $employeeIds = $rows->pluck('created_by')->merge($rows->pluck('updated_by'))->filter()->unique();
        $employees = Employee::whereIn('id', $employeeIds)->get(['id', 'employee_name'])->keyBy('id');

        $sorted = $rows->sortByDesc(fn ($row) => max($row->created_at ?? '', $row->updated_at ?? ''))->values();

        $perPage = max(1, $perPage);
        $currentPage = max(1, $page);
        $slice = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $items = $slice->map(fn ($row) => [
            'document_type' => $row->document_type,
            'document_id' => (int) $row->document_id,
            'document_number' => $row->document_number,
            'created_by' => $row->created_by ? (int) $row->created_by : null,
            'created_by_name' => $row->created_by ? ($employees->get($row->created_by)?->employee_name) : null,
            'updated_by' => $row->updated_by ? (int) $row->updated_by : null,
            'updated_by_name' => $row->updated_by ? ($employees->get($row->updated_by)?->employee_name) : null,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
        ]);

        return new LengthAwarePaginator(
            $items,
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }
}

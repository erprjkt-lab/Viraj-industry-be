<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\DB;

class SalesFunnelReportService
{
    /**
     * Real row counts (and value where applicable) at each sales stage for a date
     * range — counts each table directly, nothing inferred or carried forward.
     */
    public function get(array $filters): array
    {
        $from = $filters['from_date'] ?? null;
        $to = $filters['to_date'] ?? null;

        $count = function (string $table, string $dateColumn) use ($from, $to) {
            $query = DB::table($table)->whereNull('deleted_at');
            if ($from) {
                $query->whereDate($dateColumn, '>=', $from);
            }
            if ($to) {
                $query->whereDate($dateColumn, '<=', $to);
            }

            return $query->count();
        };

        $enquiries = $count('sales_enquiries', 'enquiry_date');
        $quotations = $count('sales_quotations', 'quotation_date');
        $orders = $count('sales_orders', 'order_date');
        $challans = $count('delivery_challans', 'challan_date');
        $invoices = $count('sales_invoices', 'invoice_date');

        return [
            'from_date' => $from,
            'to_date' => $to,
            'stages' => [
                ['stage' => 'Enquiry', 'count' => $enquiries],
                ['stage' => 'Quotation', 'count' => $quotations],
                ['stage' => 'Order', 'count' => $orders],
                ['stage' => 'Delivery Challan', 'count' => $challans],
                ['stage' => 'Invoice', 'count' => $invoices],
            ],
        ];
    }
}

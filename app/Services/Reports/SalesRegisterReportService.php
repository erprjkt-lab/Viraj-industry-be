<?php

namespace App\Services\Reports;

use App\Models\Employee;
use App\Models\SalesInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SalesRegisterReportService
{
    /**
     * Posted sales invoice register, real net_amount from each invoice.
     * Scoped to invoices this employee created, unless super-admin.
     */
    public function get(Employee $employee, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = SalesInvoice::query()->with('party:id,party_name');

        if (! $employee->is_super_admin) {
            $query->where('created_by', $employee->id);
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', (int) $filters['party_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('invoice_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('invoice_date', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('invoice_date')->paginate($perPage);

        $page->getCollection()->transform(fn (SalesInvoice $inv) => [
            'id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'party' => $inv->party?->party_name,
            'status' => $inv->status,
            'taxable_amount' => (float) $inv->taxable_amount,
            'tax_amount' => (float) $inv->tax_amount,
            'net_amount' => (float) $inv->net_amount,
        ]);

        return $page;
    }
}

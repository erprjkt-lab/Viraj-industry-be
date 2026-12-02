<?php

namespace App\Services\Reports;

use App\Models\Employee;
use App\Models\Grn;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GrnRegisterReportService
{
    private const STATUS_LABELS = [
        Grn::STATUS_RECEIVED => 'Received',
        Grn::STATUS_QC_PENDING => 'QC Pending',
        Grn::STATUS_COMPLETED => 'Completed',
        Grn::STATUS_CANCELLED => 'Cancelled',
    ];

    /**
     * Every GRN with real accepted/rejected qty summed from its own items.
     * Scoped to GRNs this employee created, unless super-admin.
     */
    public function get(Employee $employee, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Grn::query()
            ->with('supplier:id,party_name')
            ->withSum('items as total_accepted_qty', 'accepted_qty')
            ->withSum('items as total_rejected_qty', 'rejected_qty');

        if (! $employee->is_super_admin) {
            $query->where('created_by', $employee->id);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', (int) $filters['supplier_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('grn_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('grn_date', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('grn_date')->paginate($perPage);

        $page->getCollection()->transform(fn (Grn $grn) => [
            'id' => $grn->id,
            'grn_no' => $grn->grn_no,
            'grn_date' => $grn->grn_date?->toDateString(),
            'supplier' => $grn->supplier?->party_name,
            'status' => $grn->status,
            'status_label' => self::STATUS_LABELS[$grn->status] ?? 'Unknown',
            'total_accepted_qty' => (float) ($grn->total_accepted_qty ?? 0),
            'total_rejected_qty' => (float) ($grn->total_rejected_qty ?? 0),
        ]);

        return $page;
    }
}

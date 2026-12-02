<?php

namespace App\Services\Reports;

use App\Models\Employee;
use App\Models\ProductionReceipt;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductionOutputReportService
{
    /**
     * Every real production receipt (received_qty, received_at) against its job card's ordered_qty.
     * Scoped to job cards this employee created, unless super-admin.
     */
    public function get(Employee $employee, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = ProductionReceipt::query()
            ->with(['jobCard:id,job_card_number,ordered_qty,created_by', 'item:id,item_code,item_name']);

        if (! $employee->is_super_admin) {
            $query->whereHas('jobCard', fn ($q) => $q->where('created_by', $employee->id));
        }

        if (! empty($filters['job_card_id'])) {
            $query->where('job_card_id', (int) $filters['job_card_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('received_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('received_at', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('received_at')->paginate($perPage);

        $page->getCollection()->transform(fn (ProductionReceipt $r) => [
            'id' => $r->id,
            'job_card_number' => $r->jobCard?->job_card_number,
            'ordered_qty' => $r->jobCard ? (float) $r->jobCard->ordered_qty : null,
            'item_code' => $r->item?->item_code,
            'item_name' => $r->item?->item_name,
            'received_qty' => (float) $r->received_qty,
            'received_at' => $r->received_at?->toDateTimeString(),
        ]);

        return $page;
    }
}

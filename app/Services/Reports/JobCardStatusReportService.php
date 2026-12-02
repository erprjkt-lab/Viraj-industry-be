<?php

namespace App\Services\Reports;

use App\Models\Employee;
use App\Models\JobCard;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobCardStatusReportService
{
    /**
     * Full job card list with real status/target date, scoped to the employee's
     * own job cards unless they are a super-admin (sees everything).
     */
    public function get(Employee $employee, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = JobCard::query()
            ->with([
                'item:id,item_code,item_name',
                'party:id,party_name',
                'currentProcess:id,process_name',
            ]);

        if (! $employee->is_super_admin) {
            $query->where('created_by', $employee->id);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (int) $filters['status']);
        }

        if (! empty($filters['item_id'])) {
            $query->where('item_id', (int) $filters['item_id']);
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', (int) $filters['party_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('job_card_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('job_card_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['overdue_only'])) {
            $query->whereDate('target_date', '<', now()->toDateString())
                ->whereNotIn('status', [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED]);
        }

        return $query->orderByDesc('job_card_date')->paginate($perPage);
    }
}

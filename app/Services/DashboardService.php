<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Grn;
use App\Models\ItemStock;
use App\Models\JobCard;
use App\Models\SalesOrder;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * Low Stock — item + location quantities under reorder level.
     * No per-employee ownership exists on stock, so this widget is global
     * to everyone holding "read stock" (not scoped to "my data").
     */
    public function lowStock(int $limit = 20): array
    {
        $rows = ItemStock::query()
            ->join('item_master', 'item_master.id', '=', 'item_stocks.item_id')
            ->whereNotNull('item_master.reorder_level')
            ->where('item_master.reorder_level', '>', 0)
            ->whereColumn('item_stocks.qty', '<', 'item_master.reorder_level')
            ->orderByRaw('(item_master.reorder_level - item_stocks.qty) DESC')
            ->limit($limit)
            ->get([
                'item_stocks.item_id',
                'item_stocks.location_id',
                'item_stocks.qty',
                'item_master.item_name',
                'item_master.reorder_level',
            ]);

        return $rows->map(fn ($row) => [
            'item_id' => (int) $row->item_id,
            'item_name' => $row->item_name,
            'location_id' => (int) $row->location_id,
            'qty' => (float) $row->qty,
            'reorder_level' => (float) $row->reorder_level,
        ])->all();
    }

    /**
     * Pending QC — GRNs still awaiting QC, scoped to the GRNs this employee logged.
     */
    public function pendingQc(Employee $employee, int $limit = 20): array
    {
        $query = Grn::query()
            ->with('supplier')
            ->where('status', Grn::STATUS_QC_PENDING);

        $this->scopeToOwnRecords($query, $employee);

        $rows = $query->orderBy('grn_date')->limit($limit)->get();

        return $rows->map(fn (Grn $grn) => [
            'id' => $grn->id,
            'grn_no' => $grn->grn_no,
            'supplier' => $grn->supplier?->party_name,
            'grn_date' => $grn->grn_date?->toDateString(),
            'days_pending' => (int) Carbon::parse($grn->grn_date)->diffInDays(now()),
        ])->all();
    }

    /**
     * Job Cards grouped by status, scoped to job cards this employee created.
     */
    public function jobCardStages(Employee $employee): array
    {
        $query = JobCard::query();
        $this->scopeToOwnRecords($query, $employee);

        $counts = $query->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = [
            JobCard::STATUS_DRAFT => 'Draft',
            JobCard::STATUS_IN_PROGRESS => 'In Progress',
            JobCard::STATUS_ON_HOLD => 'On Hold',
            JobCard::STATUS_COMPLETED => 'Completed',
            JobCard::STATUS_CLOSED => 'Closed',
        ];

        $result = [];
        foreach ($labels as $status => $label) {
            $result[] = [
                'status' => $status,
                'label' => $label,
                'count' => (int) ($counts[$status] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Overdue Jobs — target date passed, not completed/closed, scoped to own job cards.
     */
    public function overdueJobs(Employee $employee, int $limit = 20): array
    {
        $query = JobCard::query()
            ->whereDate('target_date', '<', now()->toDateString())
            ->whereNotIn('status', [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED]);

        $this->scopeToOwnRecords($query, $employee);

        $rows = $query->orderBy('target_date')->limit($limit)->get();

        return $rows->map(fn (JobCard $jobCard) => [
            'id' => $jobCard->id,
            'job_card_number' => $jobCard->job_card_number,
            'target_date' => $jobCard->target_date?->toDateString(),
            'days_overdue' => (int) Carbon::parse($jobCard->target_date)->diffInDays(now()),
        ])->all();
    }

    /**
     * Pending Deliveries — sales order lines not fully dispatched, scoped to own orders.
     */
    public function pendingDeliveries(Employee $employee, int $limit = 20): array
    {
        $query = SalesOrder::query()
            ->with(['party', 'items' => function ($q) {
                $q->whereColumn('dispatch_qty', '<', 'qty');
            }])
            ->whereIn('status', [SalesOrder::STATUS_CONFIRMED])
            ->whereHas('items', function ($q) {
                $q->whereColumn('dispatch_qty', '<', 'qty');
            });

        $this->scopeToOwnRecords($query, $employee);

        $rows = $query->orderBy('order_date')->limit($limit)->get();

        return $rows->map(function (SalesOrder $order) {
            $pendingQty = $order->items->sum(fn ($item) => $item->qty - $item->dispatch_qty);

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'party' => $order->party?->party_name,
                'order_date' => $order->order_date?->toDateString(),
                'pending_qty' => (float) $pendingQty,
            ];
        })->all();
    }

    /**
     * Super-admins see every record; everyone else sees only what they created.
     */
    private function scopeToOwnRecords(\Illuminate\Database\Eloquent\Builder $query, Employee $employee): void
    {
        if (! $employee->is_super_admin) {
            $query->where('created_by', $employee->id);
        }
    }
}

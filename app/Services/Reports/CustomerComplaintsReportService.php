<?php

namespace App\Services\Reports;

use App\Models\CustomerComplaint;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerComplaintsReportService
{
    private const STATUS_LABELS = [
        CustomerComplaint::STATUS_OPEN => 'Open',
        CustomerComplaint::STATUS_IN_REVIEW => 'In Review',
        CustomerComplaint::STATUS_RESOLVED => 'Resolved',
        CustomerComplaint::STATUS_CLOSED => 'Closed',
    ];

    /**
     * Every real complaint with its resolution count and latest resolution date, if any.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = CustomerComplaint::query()
            ->with(['party:id,party_name', 'item:id,item_code,item_name'])
            ->withCount('resolutions')
            ->withMax('resolutions as last_resolved_at', 'resolved_at');

        if (! empty($filters['party_id'])) {
            $query->where('party_id', (int) $filters['party_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('complaint_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('complaint_date', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('complaint_date')->paginate($perPage);

        $page->getCollection()->transform(fn (CustomerComplaint $c) => [
            'id' => $c->id,
            'complaint_number' => $c->complaint_number,
            'complaint_date' => $c->complaint_date?->toDateString(),
            'party' => $c->party?->party_name,
            'item_code' => $c->item?->item_code,
            'item_name' => $c->item?->item_name,
            'returned_qty' => $c->returned_qty !== null ? (float) $c->returned_qty : null,
            'status' => $c->status,
            'status_label' => self::STATUS_LABELS[$c->status] ?? 'Unknown',
            'resolutions_count' => (int) $c->resolutions_count,
            'last_resolved_at' => $c->last_resolved_at,
        ]);

        return $page;
    }
}

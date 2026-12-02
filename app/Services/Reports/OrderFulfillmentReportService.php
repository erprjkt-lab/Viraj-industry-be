<?php

namespace App\Services\Reports;

use App\Models\SalesOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderFulfillmentReportService
{
    /**
     * Every sales order line, ordered qty vs real dispatch_qty already posted on it.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = SalesOrder::query()
            ->with(['party:id,party_name', 'items.item:id,item_code,item_name']);

        if (! empty($filters['party_id'])) {
            $query->where('party_id', (int) $filters['party_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('order_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('order_date', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('order_date')->paginate($perPage);

        $page->getCollection()->transform(fn (SalesOrder $order) => [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_date' => $order->order_date?->toDateString(),
            'party' => $order->party?->party_name,
            'status' => $order->status,
            'lines' => $order->items->map(fn ($item) => [
                'item_code' => $item->item?->item_code,
                'item_name' => $item->item?->item_name,
                'ordered_qty' => (float) $item->qty,
                'dispatched_qty' => (float) $item->dispatch_qty,
                'pending_qty' => (float) ($item->qty - $item->dispatch_qty),
            ])->all(),
        ]);

        return $page;
    }
}

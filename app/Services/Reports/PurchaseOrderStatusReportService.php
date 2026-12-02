<?php

namespace App\Services\Reports;

use App\Models\PurchaseOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PurchaseOrderStatusReportService
{
    /**
     * Real ordered_qty vs received_qty per PO line, straight from purchase_order_items.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = PurchaseOrder::query()
            ->with(['supplier:id,party_name', 'items.item:id,item_code,item_name']);

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', (int) $filters['supplier_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('po_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('po_date', '<=', $filters['to_date']);
        }

        $page = $query->orderByDesc('po_date')->paginate($perPage);

        $page->getCollection()->transform(fn (PurchaseOrder $po) => [
            'id' => $po->id,
            'po_number' => $po->po_number,
            'po_date' => $po->po_date?->toDateString(),
            'supplier' => $po->supplier?->party_name,
            'status' => $po->status,
            'lines' => $po->items->map(fn ($item) => [
                'item_code' => $item->item?->item_code,
                'item_name' => $item->item?->item_name,
                'ordered_qty' => (float) $item->ordered_qty,
                'received_qty' => (float) $item->received_qty,
                'pending_qty' => (float) ($item->ordered_qty - $item->received_qty),
            ])->all(),
        ]);

        return $page;
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardQtyRevisionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'old_qty' => $this->old_qty,
            'new_qty' => $this->new_qty,
            // Only meaningful when sales_order_changed; a null line there means "no sales order".
            'sales_order_changed' => (bool) $this->sales_order_changed,
            'old_sales_order_line_id' => $this->old_sales_order_line_id,
            'old_sales_order_number' => $this->whenLoaded(
                'oldSalesOrderLine',
                fn () => $this->oldSalesOrderLine?->salesOrder?->order_number
            ),
            'new_sales_order_line_id' => $this->new_sales_order_line_id,
            'new_sales_order_number' => $this->whenLoaded(
                'newSalesOrderLine',
                fn () => $this->newSalesOrderLine?->salesOrder?->order_number
            ),
            'reason' => $this->reason,
            'revised_by' => $this->revised_by,
            'revised_at' => $this->revised_at?->toISOString(),
        ];
    }
}

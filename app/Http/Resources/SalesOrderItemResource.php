<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesOrderItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'sales_order_id' => $this->sales_order_id,
            'order_number' => $this->whenLoaded('salesOrder', fn () => $this->salesOrder?->order_number),
            'order_date' => $this->whenLoaded('salesOrder', fn () => $this->salesOrder?->order_date?->toDateString()),
            'order_status' => $this->whenLoaded('salesOrder', fn () => $this->salesOrder?->status),
            'party_id' => $this->whenLoaded('salesOrder', fn () => $this->salesOrder?->party_id),
            'party_name' => $this->whenLoaded('salesOrder', fn () => $this->salesOrder?->party?->party_name),
            'sales_quotation_item_id' => $this->sales_quotation_item_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'qty' => $this->qty,
            'rate' => $this->rate,
            'quoted_rate' => $this->quoted_rate,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'committed_date' => $this->committed_date?->toDateString(),
            'item_remark' => $this->item_remark,
        ];
    }
}

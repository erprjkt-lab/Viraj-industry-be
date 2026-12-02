<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryChallanItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'delivery_challan_id' => $this->delivery_challan_id,
            'sales_order_item_id' => $this->sales_order_item_id,
            'sales_order_id' => $this->whenLoaded('salesOrderItem', fn () => $this->salesOrderItem?->sales_order_id),
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'dispatch_qty' => $this->dispatch_qty,
            'rate' => $this->rate,
            'order_rate' => $this->order_rate,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'billed_qty' => $this->billed_qty,
            'item_remark' => $this->item_remark,
            'stocks' => DeliveryChallanItemStockResource::collection($this->whenLoaded('stocks')),
        ];
    }
}

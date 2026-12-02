<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryChallanItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'delivery_challan_id' => $this->delivery_challan_id,
            'challan_number' => $this->challan_number,
            'challan_date' => $this->challan_date,
            'challan_status' => $this->challan_status,
            'party_id' => $this->party_id,
            'party_name' => $this->party_name,
            'sales_order_item_id' => $this->sales_order_item_id,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->uom_name,
            'uom_code' => $this->uom_code,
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
        ];
    }
}

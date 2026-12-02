<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesQuotationItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'sales_quotation_id' => $this->sales_quotation_id,
            'sales_enquiry_item_id' => $this->sales_enquiry_item_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'qty' => $this->qty,
            'rate' => $this->rate,
            'tool_cost' => $this->tool_cost,
            'gauge_cost' => $this->gauge_cost,
            'sample_cost' => $this->sample_cost,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'delivery_time' => $this->delivery_time,
            'drawing_rev_no' => $this->drawing_rev_no,
            'item_remark' => $this->item_remark,
        ];
    }
}

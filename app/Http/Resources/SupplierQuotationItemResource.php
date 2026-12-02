<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SupplierQuotationItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'supplier_quotation_id' => $this->supplier_quotation_id,
            'purchase_enquiry_item_id' => $this->purchase_enquiry_item_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'quoted_qty' => $this->quoted_qty,
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'rate' => $this->rate,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'delivery_date' => $this->delivery_date?->toDateString(),
            'remarks' => $this->remarks,
        ];
    }
}

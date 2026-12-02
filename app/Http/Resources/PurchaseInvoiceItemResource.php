<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseInvoiceItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'grn_item_id' => $this->grn_item_id,
            'item_id' => $this->item_id,
            'item_code' => $this->whenLoaded('item', fn () => $this->item?->item_code),
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'uom_id' => $this->uom_id,
            'uom_name' => $this->whenLoaded('uom', fn () => $this->uom?->name),
            'qty' => $this->qty,
            'rate' => $this->rate,
            'grn_rate' => $this->grn_rate,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'item_remark' => $this->item_remark,
        ];
    }
}

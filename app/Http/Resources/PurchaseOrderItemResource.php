<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_order_id' => $this->purchase_order_id,
            'po_number' => $this->whenLoaded('purchaseOrder', fn () => $this->purchaseOrder?->po_number),
            'po_date' => $this->whenLoaded('purchaseOrder', fn () => $this->purchaseOrder?->po_date?->toDateString()),
            'po_status' => $this->whenLoaded('purchaseOrder', fn () => $this->purchaseOrder?->status),
            'supplier_id' => $this->whenLoaded('purchaseOrder', fn () => $this->purchaseOrder?->supplier_id),
            'supplier_name' => $this->whenLoaded('purchaseOrder', fn () => $this->purchaseOrder?->supplier?->party_name),
            'supplier_quotation_item_id' => $this->supplier_quotation_item_id,
            'purchase_enquiry_item_id' => $this->purchase_enquiry_item_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'ordered_qty' => $this->ordered_qty,
            'received_qty' => $this->received_qty,
            'pending_qty' => max(0, (float) $this->ordered_qty - (float) $this->received_qty),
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

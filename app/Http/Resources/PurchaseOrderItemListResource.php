<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_order_id' => $this->purchase_order_id,
            'po_number' => $this->po_number,
            'po_date' => $this->po_date,
            'po_status' => $this->po_status,
            'supplier_id' => $this->supplier_id,
            'supplier_name' => $this->supplier_name,
            'supplier_quotation_item_id' => $this->supplier_quotation_item_id,
            'purchase_enquiry_item_id' => $this->purchase_enquiry_item_id,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'batch_tracking' => (bool) $this->batch_tracking,
            'heat_tracking' => (bool) $this->heat_tracking,
            'serial_tracking' => (bool) $this->serial_tracking,
            'ordered_qty' => $this->ordered_qty,
            'received_qty' => $this->received_qty,
            'pending_qty' => max(0, (float) $this->ordered_qty - (float) $this->received_qty),
            'uom_id' => $this->uom_id,
            'uom_name' => $this->uom_name,
            'uom_code' => $this->uom_code,
            'rate' => $this->rate,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'delivery_date' => $this->delivery_date,
            'remarks' => $this->remarks,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseEnquiryItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_enquiry_id' => $this->purchase_enquiry_id,
            'enquiry_number' => $this->enquiry_number,
            'enquiry_date' => $this->enquiry_date,
            'enquiry_due_date' => $this->enquiry_due_date,
            'priority' => $this->priority,
            'enquiry_status' => $this->enquiry_status,
            'purchase_requisition_item_id' => $this->purchase_requisition_item_id,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'item_description' => $this->item_description,
            'required_qty' => $this->required_qty,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->uom_name,
            'uom_code' => $this->uom_code,
            'required_date' => $this->required_date,
            'preferred_delivery_date' => $this->preferred_delivery_date,
            'remarks' => $this->remarks,
            'purchase_order_id' => $this->purchase_order_id,
            'purchase_order_number' => $this->purchase_order_number,
        ];
    }
}

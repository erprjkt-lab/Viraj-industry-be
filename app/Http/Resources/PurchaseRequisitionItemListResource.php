<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseRequisitionItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_requisition_id' => $this->purchase_requisition_id,
            'requisition_number' => $this->requisition_number,
            'requisition_date' => $this->requisition_date,
            'requisition_status' => $this->requisition_status,
            'priority' => $this->priority,
            'department_id' => $this->department_id,
            'department_name' => $this->department_name,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'item_description' => $this->item_description,
            'required_qty' => $this->required_qty,
            'pending_qty' => $this->pending_qty,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->uom_name,
            'uom_code' => $this->uom_code,
            'required_date' => $this->required_date,
            'remarks' => $this->remarks,
        ];
    }
}

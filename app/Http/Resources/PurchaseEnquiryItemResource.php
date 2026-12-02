<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseEnquiryItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_enquiry_id' => $this->purchase_enquiry_id,
            'purchase_requisition_item_id' => $this->purchase_requisition_item_id,
            'source_pr_number' => $this->whenLoaded(
                'purchaseRequisitionItem',
                fn () => $this->purchaseRequisitionItem?->purchaseRequisition?->requisition_number,
            ),
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'item_description' => $this->item_description,
            'required_qty' => $this->required_qty,
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'required_date' => $this->required_date?->toDateString(),
            'preferred_delivery_date' => $this->preferred_delivery_date?->toDateString(),
            'remarks' => $this->remarks,
        ];
    }
}

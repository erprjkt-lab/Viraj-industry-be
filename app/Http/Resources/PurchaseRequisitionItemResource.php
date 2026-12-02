<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseRequisitionItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_requisition_id' => $this->purchase_requisition_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'item_description' => $this->item_description,
            'required_qty' => $this->required_qty,
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'required_date' => $this->required_date?->toDateString(),
            'pending_qty' => $this->pending_qty,
            'remarks' => $this->remarks,
        ];
    }
}

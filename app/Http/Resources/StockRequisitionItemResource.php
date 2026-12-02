<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StockRequisitionItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'stock_requisition_id' => $this->stock_requisition_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'required_qty' => $this->required_qty,
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'pending_qty' => $this->pending_qty,
            'remarks' => $this->remarks,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OpeningStockItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'opening_stock_id' => $this->opening_stock_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'location_id' => $this->location_id,
            'location' => LocationResource::make($this->whenLoaded('location')),
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'serial_no' => $this->serial_no,
            'qty' => $this->qty,
            'rate' => $this->rate,
            'remarks' => $this->remarks,
            'stock_movement_id' => $this->stock_movement_id,
        ];
    }
}

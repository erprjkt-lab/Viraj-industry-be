<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryChallanItemStockResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'delivery_challan_item_id' => $this->delivery_challan_item_id,
            'location_id' => $this->location_id,
            'location_name' => $this->whenLoaded('location', fn () => $this->location?->name),
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'serial_no' => $this->serial_no,
            'qty' => $this->qty,
            'stock_movement_id' => $this->stock_movement_id,
        ];
    }
}

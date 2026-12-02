<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StockTransferResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'transfer_number' => $this->transfer_number,
            'transfer_date' => $this->transfer_date?->toDateString(),
            'from_location_id' => $this->from_location_id,
            'from_location' => LocationResource::make($this->whenLoaded('fromLocation')),
            'to_location_id' => $this->to_location_id,
            'to_location' => LocationResource::make($this->whenLoaded('toLocation')),
            'remarks' => $this->remarks,
            'items' => StockTransferItemResource::collection($this->whenLoaded('items')),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

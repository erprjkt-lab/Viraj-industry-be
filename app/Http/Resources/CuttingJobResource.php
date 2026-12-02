<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CuttingJobResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'raw_item_id' => $this->raw_item_id,
            'raw_item_name' => $this->whenLoaded('rawItem', fn () => $this->rawItem?->item_name),
            'store_location_id' => $this->store_location_id,
            'store_location_name' => $this->whenLoaded('storeLocation', fn () => $this->storeLocation?->name),
            'issued_qty' => $this->issued_qty,
            'cut_qty' => $this->cut_qty,
            'end_piece_qty' => $this->end_piece_qty,
            'returned_qty' => $this->returned_qty,
            'status' => $this->status,
            'stock_movement_id' => $this->stock_movement_id,
            'return_stock_movement_id' => $this->return_stock_movement_id,
            'logs' => CuttingLogResource::collection($this->whenLoaded('logs')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

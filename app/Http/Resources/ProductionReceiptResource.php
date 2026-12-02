<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductionReceiptResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'process_log_id' => $this->process_log_id,
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'store_location_id' => $this->store_location_id,
            'store_location_name' => $this->whenLoaded('storeLocation', fn () => $this->storeLocation?->name),
            'received_qty' => $this->received_qty,
            'received_at' => $this->received_at?->toISOString(),
            'stock_movement_id' => $this->stock_movement_id,
        ];
    }
}

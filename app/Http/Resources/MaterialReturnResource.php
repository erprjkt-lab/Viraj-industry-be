<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MaterialReturnResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_bom_requirement_id' => $this->job_card_bom_requirement_id,
            'component_item_id' => $this->whenLoaded('requirement', fn () => $this->requirement?->component_item_id),
            'component_name' => $this->whenLoaded('requirement', fn () => $this->requirement?->component?->item_name),
            'store_location_id' => $this->store_location_id,
            'store_location_name' => $this->whenLoaded('storeLocation', fn () => $this->storeLocation?->name),
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'returned_qty' => $this->returned_qty,
            'return_date' => $this->return_date?->toDateString(),
            'returned_by' => $this->returned_by,
            'stock_movement_id' => $this->stock_movement_id,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

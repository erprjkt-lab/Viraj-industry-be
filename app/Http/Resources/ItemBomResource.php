<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ItemBomResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'component_item_id' => $this->component_item_id,
            'component_name' => $this->whenLoaded('component', fn () => $this->component->item_name),
            'quantity_per_unit' => $this->quantity_per_unit,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->whenLoaded('uom', fn () => $this->uom?->name),
            'scrap_allowance_percent' => $this->scrap_allowance_percent,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

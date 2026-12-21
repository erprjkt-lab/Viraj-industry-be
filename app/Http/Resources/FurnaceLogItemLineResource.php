<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FurnaceLogItemLineResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'heat_code' => $this->heat_code,
            'mould_box_nos' => $this->mould_box_nos,
            'sequence_no' => $this->sequence_no,
        ];
    }
}

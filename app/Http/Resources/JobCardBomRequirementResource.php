<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardBomRequirementResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'process_id' => $this->process_id,
            'component_item_id' => $this->component_item_id,
            'component_name' => $this->whenLoaded('component', fn () => $this->component?->item_name),
            'required_qty' => $this->required_qty,
            'issued_qty' => $this->issued_qty,
            'returned_qty' => $this->returned_qty,
        ];
    }
}

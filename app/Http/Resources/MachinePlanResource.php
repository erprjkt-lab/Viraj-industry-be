<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MachinePlanResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'machine_id' => $this->machine_id,
            'machine_name' => $this->whenLoaded('machine', fn () => $this->machine?->item_name),
            'job_card_id' => $this->job_card_id,
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'sequence_no' => $this->sequence_no,
            'status' => $this->status,
        ];
    }
}

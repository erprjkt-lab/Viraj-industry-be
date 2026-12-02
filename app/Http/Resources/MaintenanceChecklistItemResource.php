<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceChecklistItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'schedule_id' => $this->schedule_id,
            'item_text' => $this->item_text,
            'frequency_value' => $this->frequency_value,
            'frequency_unit' => $this->frequency_unit,
            'last_done_at' => $this->last_done_at?->toDateString(),
            'next_due_at' => $this->next_due_at?->toDateString(),
            'is_due' => $this->isDue(),
            'sequence_no' => $this->sequence_no,
            'machine_id' => $this->whenLoaded('schedule', fn () => $this->schedule?->machine_id),
            'machine_name' => $this->whenLoaded('schedule', fn () => $this->schedule?->machine?->item_name),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

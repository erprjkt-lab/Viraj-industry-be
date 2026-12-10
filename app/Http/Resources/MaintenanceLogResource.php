<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceLogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'machine_id' => $this->machine_id,
            'machine_name' => $this->whenLoaded('machine', fn () => $this->machine?->item_name),
            'checklist_item_id' => $this->checklist_item_id,
            'checklist_item_text' => $this->whenLoaded('checklistItem', fn () => $this->checklistItem?->item_text),
            'type' => $this->type,
            'reported_at' => $this->reported_at?->toISOString(),
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'downtime_minutes' => $this->downtime_minutes,
            'performed_by' => $this->performed_by,
            'performed_by_name' => $this->whenLoaded('performedBy', fn () => $this->performedBy?->name),
            'description' => $this->description,
            'measured_value' => $this->measured_value,
            'heat_count' => $this->heat_count,
            'cost' => $this->cost,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'approved_by_name' => $this->whenLoaded('approvedBy', fn () => $this->approvedBy?->name),
            'approved_at' => $this->approved_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

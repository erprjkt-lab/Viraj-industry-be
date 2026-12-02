<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FurnaceLogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'log_date' => $this->log_date?->format('Y-m-d'),
            'supervisor_id' => $this->supervisor_id,
            'supervisor_name' => $this->whenLoaded('supervisor', fn () => $this->supervisor?->name),
            'furnace_id' => $this->furnace_id,
            'furnace_name' => $this->whenLoaded('furnace', fn () => $this->furnace?->item_name),
            'grade_id' => $this->grade_id,
            'grade_name' => $this->whenLoaded('grade', fn () => $this->grade?->name),
            'prepared_by' => $this->prepared_by,
            'prepared_by_name' => $this->whenLoaded('preparer', fn () => $this->preparer?->name),
            'reviewed_by' => $this->reviewed_by,
            'reviewed_by_name' => $this->whenLoaded('reviewer', fn () => $this->reviewer?->name),
            'items' => FurnaceLogItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

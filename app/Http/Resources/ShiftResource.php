<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ShiftResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'shift_name' => $this->shift_name,
            'shift_start' => $this->shift_start,
            'shift_end' => $this->shift_end,
            'lunch_start' => $this->lunch_start,
            'lunch_end' => $this->lunch_end,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

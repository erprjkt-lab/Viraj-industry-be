<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProcessResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'process_name' => $this->process_name,
            'process_code' => $this->process_code,
            'cycle_time' => $this->cycle_time,
            'inspection_required' => (bool) $this->inspection_required,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LocationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'parent_location_id' => $this->parent_location_id,
            'parent_name' => $this->whenLoaded('parent', fn () => $this->parent?->name),
            'location_type' => $this->location_type,
            'is_active' => $this->is_active,
            'children' => $this->whenLoaded('childrenRecursive', function () {
                return LocationResource::collection($this->childrenRecursive);
            }),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

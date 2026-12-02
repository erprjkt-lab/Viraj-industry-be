<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'icon' => $this->icon,
            'route' => $this->route,
            'module_key' => $this->module_key,
            'actions' => $this->actions,
            'sequence' => $this->sequence,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

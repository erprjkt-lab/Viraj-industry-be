<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ItemCostingItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'costing_id' => $this->costing_id,
            'material_name' => $this->material_name,
            'formula_type' => $this->formula_type,
            'rate' => $this->rate,
            'rate2' => $this->rate2,
            'batch' => $this->batch,
            'use_material' => $this->use_material,
            'costing' => $this->costing,
            'sequence_no' => $this->sequence_no,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

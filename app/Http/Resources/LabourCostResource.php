<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LabourCostResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'entry_date' => $this->entry_date?->format('Y-m-d'),
            'month' => $this->month,
            'year' => $this->year,
            'total_casting' => $this->total_casting,
            'total_salary' => $this->total_salary,
            'cost_per_kg' => $this->cost_per_kg,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

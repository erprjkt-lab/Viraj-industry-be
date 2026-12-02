<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InspectionParameterResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'param_type' => $this->param_type,
            'parameter' => $this->parameter,
            'specification' => $this->specification,
            'min' => $this->min,
            'max' => $this->max,
            'machine_tool' => $this->machine_tool,
            'instrument' => $this->instrument,
            'char_class' => $this->char_class,
            'size' => $this->size,
            'frequency' => $this->frequency,
            'freq_unit' => $this->freq_unit,
            'reaction_plan' => $this->reaction_plan,
            'control_method' => $this->control_method,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

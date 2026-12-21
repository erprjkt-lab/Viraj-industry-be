<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FurnaceLogItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'furnace_log_id' => $this->furnace_log_id,
            'sr_no' => $this->sr_no,
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'heat_code' => $this->heat_code,
            // Every item this heat was poured into; item_id / heat_code / mould_box_nos mirror the first.
            'lines' => FurnaceLogItemLineResource::collection($this->whenLoaded('lines')),
            'melting_scrap_pct' => $this->melting_scrap_pct,
            'melting_foundry_return_pct' => $this->melting_foundry_return_pct,
            'melting_ms_kg' => $this->melting_ms_kg,
            'melting_c' => $this->melting_c,
            'melting_si' => $this->melting_si,
            'melting_mn' => $this->melting_mn,
            'furnace_temp' => $this->furnace_temp,
            'ce_meter' => $this->ce_meter,
            'ce_c' => $this->ce_c,
            'ce_si' => $this->ce_si,
            'ce_h' => $this->ce_h,
            'mould_box_nos' => $this->mould_box_nos,
            'remarks' => $this->remarks,
            'loading_time' => $this->loading_time,
            'heating_time' => $this->heating_time,
            'pouring_time' => $this->pouring_time,
            'sequence_no' => $this->sequence_no,
        ];
    }
}

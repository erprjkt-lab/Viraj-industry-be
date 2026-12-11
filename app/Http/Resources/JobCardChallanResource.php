<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardChallanResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'challan_number' => $this->challan_number,
            'challan_date' => $this->challan_date?->toDateString(),
            'destination_party_id' => $this->destination_party_id,
            'destination_party_name' => $this->whenLoaded('destinationParty', fn () => $this->destinationParty?->party_name),
            'vehicle_no' => $this->vehicle_no,
            'transport_mode' => $this->transport_mode,
            'status' => $this->status,
            'items' => $this->whenLoaded('items', fn () => JobCardChallanItemResource::collection($this->items)),
        ];
    }
}

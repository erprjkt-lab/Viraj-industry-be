<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesEnquiryItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'sales_enquiry_id' => $this->sales_enquiry_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'uom_id' => $this->uom_id,
            'uom' => UomResource::make($this->whenLoaded('uom')),
            'qty' => $this->qty,
            'annual_volume' => $this->annual_volume,
            'drawing_no' => $this->drawing_no,
            'process_route' => $this->process_route,
            'fg_weight' => $this->fg_weight,
            'gross_weight' => $this->gross_weight,
            'drawing_received' => $this->drawing_received,
            'feasible_status' => $this->feasible_status,
            'item_remark' => $this->item_remark,
            'status' => $this->status,
        ];
    }
}

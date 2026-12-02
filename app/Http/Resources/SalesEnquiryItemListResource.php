<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesEnquiryItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'sales_enquiry_id' => $this->sales_enquiry_id,
            'enquiry_number' => $this->enquiry_number,
            'enquiry_date' => $this->enquiry_date,
            'enquiry_status' => $this->enquiry_status,
            'party_id' => $this->party_id,
            'party_name' => $this->party_name,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->uom_name,
            'uom_code' => $this->uom_code,
            'qty' => $this->qty,
            'annual_volume' => $this->annual_volume,
            'drawing_no' => $this->drawing_no,
            'process_route' => $this->process_route,
            'fg_weight' => $this->fg_weight,
            'gross_weight' => $this->gross_weight,
            'drawing_received' => $this->drawing_received,
            'feasible_status' => $this->feasible_status,
            'item_remark' => $this->item_remark,
            'item_status' => $this->item_status,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'party_code' => $this->party_code,
            'party_name' => $this->party_name,
            'contact_person' => $this->contact_person,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state ? ['id' => $this->state->id, 'name' => $this->state->name] : null,
            'country' => $this->country ? ['id' => $this->country->id, 'name' => $this->country->name] : null,
            'pincode' => $this->pincode,
            'gst_number' => $this->gst_number,
            'pan_number' => $this->pan_number,
            'payment_terms' => $this->payment_terms,
            'credit_days' => $this->credit_days,
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'ifsc_code' => $this->ifsc_code,
            'remarks' => $this->remarks,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'party_code' => $this->party_code,
            'party_name' => $this->party_name,
            'business_type' => $this->business_type,
            'status' => $this->status,
            'contact_person' => $this->contact_person,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'website' => $this->website,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state ? ['id' => $this->state->id, 'name' => $this->state->name] : null,
            'country' => $this->country ? ['id' => $this->country->id, 'name' => $this->country->name] : null,
            'pincode' => $this->pincode,
            'gst_number' => $this->gst_number,
            'pan_number' => $this->pan_number,
            'gst_type' => $this->gst_type,
            'credit_limit' => $this->credit_limit,
            'credit_days' => $this->credit_days,
            'opening_balance' => $this->opening_balance,
            'payment_terms' => $this->payment_terms,
            'bank_name' => $this->bank_name,
            'branch_name' => $this->branch_name,
            'account_holder_name' => $this->account_holder_name,
            'account_number' => $this->account_number,
            'ifsc_code' => $this->ifsc_code,
            'upi_id' => $this->upi_id,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

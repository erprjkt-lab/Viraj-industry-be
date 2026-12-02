<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CustomerComplaintResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'complaint_number' => $this->complaint_number,
            'complaint_date' => $this->complaint_date?->toDateString(),
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'sales_invoice_id' => $this->sales_invoice_id,
            'invoice_number' => $this->whenLoaded('salesInvoice', fn () => $this->salesInvoice?->invoice_number),
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'defect_image' => $this->defect_image,
            'defect_image_url' => $this->defect_image ? Storage::disk('public')->url($this->defect_image) : null,
            'complaint_description' => $this->complaint_description,
            'product_returned' => $this->product_returned,
            'return_location_id' => $this->return_location_id,
            'return_location_name' => $this->whenLoaded('returnLocation', fn () => $this->returnLocation?->name),
            'batch_no' => $this->batch_no,
            'returned_qty' => $this->returned_qty,
            'stock_movement_id' => $this->stock_movement_id,
            'status' => $this->status,
            'resolutions' => $this->whenLoaded('resolutions', fn () => ComplaintResolutionResource::collection($this->resolutions)),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

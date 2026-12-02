<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GrnResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'grn_no' => $this->grn_no,
            'supplier_id' => $this->supplier_id,
            'supplier' => SupplierResource::make($this->whenLoaded('supplier')),
            'supplier_doc_no' => $this->supplier_doc_no,
            'supplier_doc_date' => $this->supplier_doc_date?->toDateString(),
            'grn_date' => $this->grn_date?->toDateString(),
            'status' => $this->status,
            'remark' => $this->remark,
            'items' => GrnItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

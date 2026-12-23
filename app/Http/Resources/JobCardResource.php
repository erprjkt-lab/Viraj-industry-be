<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_number' => $this->job_card_number,
            'job_card_date' => $this->job_card_date?->toDateString(),
            'target_date' => $this->target_date?->toDateString(),
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            // The finished good's current cavity, not a copy taken at creation.
            'item_cavity' => $this->whenLoaded('item', fn () => $this->item?->cavity),
            'item_revision' => $this->item_revision,
            'sales_order_line_id' => $this->sales_order_line_id,
            'sales_order_id' => $this->whenLoaded('salesOrderLine', fn () => $this->salesOrderLine?->sales_order_id),
            'sales_order_number' => $this->whenLoaded('salesOrderLine', fn () => $this->salesOrderLine?->salesOrder?->order_number),
            'sales_order_line_qty' => $this->whenLoaded('salesOrderLine', fn () => $this->salesOrderLine?->qty),
            'plan_id' => $this->plan_id,
            'ordered_qty' => $this->ordered_qty,
            'manufacturing_route' => $this->manufacturing_route,
            'current_process_id' => $this->current_process_id,
            'current_process_name' => $this->whenLoaded('currentProcess', fn () => $this->currentProcess?->process_name),
            'output_location_id' => $this->output_location_id,
            'output_location_name' => $this->whenLoaded('outputLocation', fn () => $this->outputLocation?->name),
            'status' => $this->status,
            'remark' => $this->remark,
            'routes' => JobCardRouteResource::collection($this->whenLoaded('routes')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

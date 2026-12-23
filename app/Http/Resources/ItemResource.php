<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'item_type' => $this->item_type,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category?->name),
            'brand' => $this->brand,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->whenLoaded('uom', fn () => $this->uom?->name),
            'alternate_uom_id' => $this->alternate_uom_id,
            'alternate_uom_name' => $this->whenLoaded('alternateUom', fn () => $this->alternateUom?->name),
            'hsn_code' => $this->hsn_code,
            'gst_percent' => $this->gst_percent,
            'description' => $this->description,
            'image' => $this->image,
            'price' => $this->price,
            'reorder_level' => $this->reorder_level,
            'status' => $this->status,
            'batch_tracking' => $this->batch_tracking,
            'heat_tracking' => $this->heat_tracking,
            'serial_tracking' => $this->serial_tracking,

            // Finished Goods
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'customer_part_no' => $this->customer_part_no,
            'drawing_no' => $this->drawing_no,
            'drawing_revision' => $this->drawing_revision,
            'drawing_file' => $this->drawing_file,
            'material_grade' => $this->material_grade,
            'material_grade_name' => $this->whenLoaded('materialGrade', fn () => $this->materialGrade?->material_grade),
            'weight' => $this->weight,
            'cavity' => $this->cavity,

            // Raw Material
            'material_type' => $this->material_type,
            'shape' => $this->shape,
            'diameter' => $this->diameter,
            'width' => $this->width,
            'thickness' => $this->thickness,
            'length' => $this->length,
            'density' => $this->density,
            'color' => $this->color,

            // Machine
            'machine_make' => $this->machine_make,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'capacity' => $this->capacity,
            'power_rating' => $this->power_rating,
            'installation_date' => $this->installation_date?->toDateString(),
            'purchase_date' => $this->purchase_date?->toDateString(),
            'warranty_expiry' => $this->warranty_expiry?->toDateString(),
            'amc_expiry' => $this->amc_expiry?->toDateString(),
            'maintenance_interval' => $this->maintenance_interval,
            'machine_location' => $this->machine_location,

            // Gauge & Instrument
            'gauge_type' => $this->gauge_type,
            'instrument_range' => $this->instrument_range,
            'accuracy' => $this->accuracy,
            'least_count' => $this->least_count,
            'calibration_frequency' => $this->calibration_frequency,
            'calibration_due_date' => $this->calibration_due_date?->toDateString(),
            'certificate_number' => $this->certificate_number,
            'manufacturer' => $this->manufacturer,

            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}

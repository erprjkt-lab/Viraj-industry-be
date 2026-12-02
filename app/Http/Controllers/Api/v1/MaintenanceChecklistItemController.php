<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MaintenanceChecklistItemResource;
use App\Http\Resources\MaintenanceLogResource;
use App\Models\MaintenanceChecklistItem;
use App\Services\MaintenanceChecklistItemService;
use Illuminate\Http\Request;

class MaintenanceChecklistItemController extends ApiController
{
    public function __construct(private MaintenanceChecklistItemService $maintenanceChecklistItemService)
    {
        $this->middleware('permission:read maintenance-schedules')->only(['due']);
        $this->middleware('permission:modify maintenance-schedules')->only(['update']);
        $this->middleware('permission:delete maintenance-schedules')->only(['destroy']);
        $this->middleware('permission:write maintenance-schedules')->only(['complete']);
    }

    public function due(Request $request)
    {
        $filters = $request->only(['machine_id']);
        $items = $this->maintenanceChecklistItemService->due($filters);

        return $this->success('Due checklist items retrieved', MaintenanceChecklistItemResource::collection($items));
    }

    public function update(Request $request, MaintenanceChecklistItem $maintenanceChecklistItem)
    {
        $data = $request->validate([
            'item_text' => ['sometimes', 'string', 'max:255'],
            'frequency_value' => ['sometimes', 'integer', 'min:1'],
            'frequency_unit' => ['sometimes', 'string', 'in:days,weeks,months,run_hours'],
            'next_due_at' => ['sometimes', 'date'],
            'sequence_no' => ['sometimes', 'integer'],
        ]);

        $item = $this->maintenanceChecklistItemService->updateItem($maintenanceChecklistItem->id, $data);

        return $this->success('Checklist item updated', MaintenanceChecklistItemResource::make($item));
    }

    public function destroy(MaintenanceChecklistItem $maintenanceChecklistItem)
    {
        $this->maintenanceChecklistItemService->deleteItem($maintenanceChecklistItem->id);

        return $this->success('Checklist item deleted');
    }

    public function complete(Request $request, MaintenanceChecklistItem $maintenanceChecklistItem)
    {
        $data = $request->validate([
            'completed_at' => ['nullable', 'date'],
            'next_due_at' => ['nullable', 'date'],
            'performed_by' => ['nullable', 'integer', 'exists:employees,id'],
            'description' => ['nullable', 'string'],
            'measured_value' => ['nullable', 'string', 'max:100'],
        ]);

        $log = $this->maintenanceChecklistItemService->complete($maintenanceChecklistItem->id, $data);

        return $this->success('Checklist item completed', MaintenanceLogResource::make($log));
    }
}

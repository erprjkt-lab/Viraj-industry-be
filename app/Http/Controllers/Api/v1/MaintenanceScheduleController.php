<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MaintenanceScheduleResource;
use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceSchedule;
use App\Services\MaintenanceScheduleService;
use Illuminate\Http\Request;

class MaintenanceScheduleController extends ApiController
{
    public function __construct(private MaintenanceScheduleService $maintenanceScheduleService)
    {
        $this->middleware('permission:read maintenance-schedules')->only(['index', 'show']);
        $this->middleware('permission:write maintenance-schedules')->only(['store']);
        $this->middleware('permission:modify maintenance-schedules')->only(['update']);
        $this->middleware('permission:delete maintenance-schedules')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['machine_id', 'status']);
        $schedules = $this->maintenanceScheduleService->getSchedules($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Maintenance schedules retrieved', MaintenanceScheduleResource::collection($schedules), $schedules);
    }

    public function show(MaintenanceSchedule $maintenanceSchedule)
    {
        $schedule = $this->maintenanceScheduleService->getScheduleById($maintenanceSchedule->id);

        return $this->success('Maintenance schedule retrieved', MaintenanceScheduleResource::make($schedule));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        $schedule = $this->maintenanceScheduleService->createSchedule($data);

        return $this->created('Maintenance schedule created', MaintenanceScheduleResource::make($schedule));
    }

    public function update(Request $request, MaintenanceSchedule $maintenanceSchedule)
    {
        $data = $request->validate($this->rules(false));

        $schedule = $this->maintenanceScheduleService->updateSchedule($maintenanceSchedule->id, $data);

        return $this->success('Maintenance schedule updated', MaintenanceScheduleResource::make($schedule));
    }

    public function destroy(MaintenanceSchedule $maintenanceSchedule)
    {
        $this->maintenanceScheduleService->deleteSchedule($maintenanceSchedule->id);

        return $this->success('Maintenance schedule deleted');
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'machine_id' => [$presence, 'integer', 'exists:item_master,id'],
            'title' => [$presence, 'string', 'max:150'],
            'assigned_to' => ['nullable', 'integer', 'exists:employees,id'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:maintenance_checklist_items,id'],
            'items.*.item_text' => ['required', 'string', 'max:255'],
            'items.*.frequency_value' => ['required', 'integer', 'min:1'],
            'items.*.frequency_unit' => ['required', 'string', 'in:' . implode(',', [
                MaintenanceChecklistItem::UNIT_DAYS,
                MaintenanceChecklistItem::UNIT_WEEKS,
                MaintenanceChecklistItem::UNIT_MONTHS,
                MaintenanceChecklistItem::UNIT_RUN_HOURS,
            ])],
            'items.*.next_due_at' => ['required', 'date'],
            'items.*.sequence_no' => ['nullable', 'integer'],
        ];
    }
}

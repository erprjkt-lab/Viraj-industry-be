<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\FurnaceLogResource;
use App\Models\FurnaceLog;
use App\Services\FurnaceLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FurnaceLogController extends ApiController
{
    /** Keeps one print to a size dompdf renders in reasonable time. */
    private const MAX_PRINT_HEATS = 500;

    public function __construct(private FurnaceLogService $furnaceLogService)
    {
        $this->middleware($this->lookupPermission('read furnace-logs', 'furnace-logs'))->only(['index', 'show', 'heatCount', 'pouringStatus', 'pdf', 'heatsPdf']);
        $this->middleware('permission:write furnace-logs')->only(['store']);
        $this->middleware('permission:modify furnace-logs')->only(['update']);
        $this->middleware('permission:delete furnace-logs')->only(['destroy', 'destroyItem']);
    }

    public function index(Request $request)
    {
        $logs = $this->furnaceLogService->getLogs(
            (int) $request->query('per_page', 15),
            $request->query('search'),
            $request->query('furnace_id') !== null ? (int) $request->query('furnace_id') : null,
            $request->query('date_from'),
            $request->query('date_to')
        );

        return $this->paginated('Furnace logs retrieved', FurnaceLogResource::collection($logs), $logs);
    }

    public function heatCount(Request $request)
    {
        $data = $request->validate([
            'furnace_id' => ['required', 'integer', 'exists:item_master,id'],
        ]);

        $counts = $this->furnaceLogService->getHeatCount($data['furnace_id']);

        return $this->success('Furnace heat count retrieved', $counts);
    }

    public function pouringStatus(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:item_master,id'],
        ]);

        return $this->success('Pouring status retrieved', $this->furnaceLogService->getPouringStatus($data['item_id']));
    }

    public function show(FurnaceLog $furnaceLog)
    {
        $furnaceLog = $this->furnaceLogService->getLogById($furnaceLog->id);

        return $this->success('Furnace log retrieved', FurnaceLogResource::make($furnaceLog));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        $furnaceLog = $this->furnaceLogService->createLog($data);

        return $this->created('Furnace log created', FurnaceLogResource::make($furnaceLog));
    }

    public function update(Request $request, FurnaceLog $furnaceLog)
    {
        $data = $request->validate($this->rules(false));

        $furnaceLog = $this->furnaceLogService->updateLog($furnaceLog->id, $data);

        return $this->success('Furnace log updated', FurnaceLogResource::make($furnaceLog));
    }

    public function destroy(FurnaceLog $furnaceLog)
    {
        $this->furnaceLogService->deleteLog($furnaceLog->id);

        return $this->success('Furnace log deleted');
    }

    public function pdf(FurnaceLog $furnaceLog)
    {
        $furnaceLog = $this->furnaceLogService->getLogById($furnaceLog->id);

        return Pdf::loadView('pdf.furnace-log', ['furnaceLog' => $furnaceLog])
            ->download("furnace-log-{$furnaceLog->id}.pdf");
    }

    /**
     * One sheet for any heats picked on the list, across days and furnaces.
     * Ids come as a comma list (?ids=12,15,18) so the FE's scalar-only query
     * builder can send them.
     */
    public function heatsPdf(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => trim($id))
            ->filter(fn ($id) => $id !== '')
            ->unique()
            ->values()
            ->all();

        $data = Validator::make(['ids' => $ids], [
            'ids' => ['required', 'array', 'max:' . self::MAX_PRINT_HEATS],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one heat to print.',
            'ids.max' => 'Select at most ' . self::MAX_PRINT_HEATS . ' heats to print at once.',
        ])->validate();

        $heats = $this->furnaceLogService->getHeatsForPrint(array_map('intval', $data['ids']));

        if ($heats->isEmpty()) {
            throw ValidationException::withMessages(['ids' => 'None of the selected heats were found.']);
        }

        return Pdf::loadView('pdf.furnace-heats', ['heats' => $heats])
            ->setPaper('a4', 'landscape')
            ->download('furnace-heats-' . now()->format('Ymd-His') . '.pdf');
    }

    public function destroyItem(FurnaceLog $furnaceLog, int $item)
    {
        $furnaceLog = $this->furnaceLogService->deleteLogItem($furnaceLog->id, $item);

        return $this->success('Heat row deleted', FurnaceLogResource::make($furnaceLog));
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'log_date' => [$presence, 'date'],
            'supervisor_id' => ['nullable', 'integer', 'exists:employees,id'],
            'furnace_id' => [$presence, 'integer', 'exists:item_master,id'],
            'grade_id' => ['nullable', 'integer', 'exists:material_grades,id'],
            'prepared_by' => ['nullable', 'integer', 'exists:employees,id'],
            'reviewed_by' => ['nullable', 'integer', 'exists:employees,id'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:furnace_log_items,id'],
            'items.*.sr_no' => ['nullable', 'integer'],
            'items.*.item_id' => ['nullable', 'integer', 'exists:item_master,id'],
            'items.*.heat_code' => ['nullable', 'string', 'max:100'],
            'items.*.melting_scrap_pct' => ['nullable', 'numeric'],
            'items.*.melting_foundry_return_pct' => ['nullable', 'numeric'],
            'items.*.melting_ms_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.melting_c' => ['nullable', 'numeric'],
            'items.*.melting_si' => ['nullable', 'numeric'],
            'items.*.melting_mn' => ['nullable', 'numeric'],
            'items.*.furnace_temp' => ['nullable', 'numeric'],
            'items.*.ce_meter' => ['nullable', 'numeric'],
            'items.*.ce_c' => ['nullable', 'numeric'],
            'items.*.ce_si' => ['nullable', 'numeric'],
            'items.*.ce_h' => ['nullable', 'numeric'],
            'items.*.mould_box_nos' => ['nullable', 'string', 'max:150'],
            // The items a heat was poured into. Sent: replaces the heat's rows.
            // Left out: item_id / heat_code / mould_box_nos above become its only row.
            'items.*.lines' => ['nullable', 'array', 'max:50'],
            'items.*.lines.*.item_id' => ['nullable', 'integer', 'exists:item_master,id'],
            'items.*.lines.*.heat_code' => ['nullable', 'string', 'max:100'],
            'items.*.lines.*.mould_box_nos' => ['nullable', 'string', 'max:150'],
            'items.*.remarks' => ['nullable', 'string', 'max:255'],
            'items.*.loading_time' => ['nullable', 'date_format:H:i'],
            'items.*.heating_time' => ['nullable', 'date_format:H:i'],
            'items.*.pouring_time' => ['nullable', 'date_format:H:i'],
            'items.*.sequence_no' => ['nullable', 'integer'],
        ];
    }
}

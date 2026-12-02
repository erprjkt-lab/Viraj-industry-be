<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ProcessLogResource;
use App\Models\JobCard;
use App\Models\ProcessLog;
use App\Services\ProcessLogService;
use Illuminate\Http\Request;

class ProcessLogController extends ApiController
{
    public function __construct(private ProcessLogService $processLogService)
    {
        $this->middleware('permission:read job-cards')->only(['index', 'show']);
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function index(Request $request, JobCard $jobCard)
    {
        $logs = $this->processLogService->getLogsForJobCard($jobCard->id, (int) $request->query('per_page', 15));
        $entryTypeSummary = $this->processLogService->getEntryTypeSummary($jobCard->id);

        return response()->json([
            'status' => 'success',
            'message' => 'Process logs retrieved',
            'data' => ProcessLogResource::collection($logs),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'last_page' => $logs->lastPage(),
                'entry_type_summary' => $entryTypeSummary,
            ],
        ]);
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $rules = [
            'process_id' => ['required', 'integer', 'exists:processes,id'],
            'previous_process_id' => ['nullable', 'integer', 'exists:processes,id'],
            'performed_by_type' => ['required', 'integer', 'in:1,2'],
            'processor_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'processor_party_id' => ['nullable', 'integer', 'exists:party_master,id'],
            'operator_id' => ['nullable', 'integer', 'exists:employees,id'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'log_date' => ['nullable', 'date'],
            'ok_qty' => ['nullable', 'numeric', 'min:0'],
            'rejected_qty' => ['nullable', 'numeric', 'min:0'],
            'bypassed_qty' => ['nullable', 'numeric', 'min:0'],
            'inbound_challan_item_id' => ['nullable', 'integer', 'exists:job_card_challan_items,id'],
            'inbound_rework_review_id' => ['nullable', 'integer', 'exists:rejection_reviews,id'],
            'is_rework' => ['nullable', 'boolean'],
            'received_doc_no' => ['nullable', 'string', 'max:50'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'finished_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'conversion_ratio' => ['nullable', 'numeric', 'min:0'],
            'production_seconds' => ['nullable', 'integer', 'min:0'],
            'downtime_seconds' => ['nullable', 'integer', 'min:0'],
            'remark' => ['nullable', 'string'],
        ];

        // A redo batch spanning more than one rework review (each review can only
        // be cited by its own log row) is posted as `logs: [...]` instead of a
        // single flat payload — each entry gets the same validation as a lone log.
        if ($request->has('logs')) {
            $payload = $request->validate([
                'logs' => ['required', 'array', 'min:1'],
                ...collect($rules)->mapWithKeys(fn ($rule, $field) => ["logs.*.{$field}" => $rule])->all(),
            ]);

            $logs = $this->processLogService->createLogs($jobCard->id, $payload['logs']);

            return $this->created('Process logs recorded', ProcessLogResource::collection($logs));
        }

        $data = $request->validate($rules);

        $log = $this->processLogService->createLog($jobCard->id, $data);

        return $this->created('Process log recorded', ProcessLogResource::make($log));
    }

    public function show(ProcessLog $processLog)
    {
        $log = $this->processLogService->getLogById($processLog->id);

        return $this->success('Process log retrieved', ProcessLogResource::make($log));
    }

    public function destroy(ProcessLog $processLog)
    {
        $this->processLogService->deleteLog($processLog->id);

        return $this->success('Process log deleted');
    }
}

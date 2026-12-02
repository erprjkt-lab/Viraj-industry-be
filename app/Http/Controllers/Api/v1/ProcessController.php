<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ProcessResource;
use App\Models\Process;
use App\Services\ProcessService;
use Illuminate\Http\Request;

class ProcessController extends ApiController
{
    public function __construct(private ProcessService $processService)
    {
        $this->middleware($this->lookupPermission('read processes', 'processes'))->only(['index', 'show']);
        $this->middleware('permission:write processes')->only(['store']);
        $this->middleware('permission:modify processes')->only(['update']);
        $this->middleware('permission:delete processes')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $processes = $this->processService->getProcesses(
            (int) $request->query('per_page', 15),
            $status !== null ? (int) $status : null,
            $request->query('search')
        );

        return $this->paginated('Processes retrieved', ProcessResource::collection($processes), $processes);
    }

    public function show(Process $process)
    {
        $process = $this->processService->getProcessById($process->id);

        return $this->success('Process retrieved', ProcessResource::make($process));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'process_name' => ['required', 'string', 'max:150', $this->uniqueProcessNameRule()],
            'process_code' => ['nullable', 'string', 'max:20'],
            'cycle_time' => ['nullable', 'integer', 'min:0'],
            'inspection_required' => ['nullable', 'boolean'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $process = $this->processService->createProcess($data);

        return $this->created('Process created', ProcessResource::make($process));
    }

    public function update(Request $request, Process $process)
    {
        $data = $request->validate([
            'process_name' => ['sometimes', 'string', 'max:150', $this->uniqueProcessNameRule($process->id)],
            'process_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'cycle_time' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'inspection_required' => ['sometimes', 'nullable', 'boolean'],
            'status' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ]);

        $process = $this->processService->updateProcess($process->id, $data);

        return $this->success('Process updated', ProcessResource::make($process));
    }

    public function destroy(Process $process)
    {
        $this->processService->deleteProcess($process->id);

        return $this->success('Process deleted');
    }

    private function uniqueProcessNameRule(?int $ignoreId = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId) {
            $exists = Process::whereRaw('LOWER(TRIM(process_name)) = ?', [mb_strtolower(trim($value))])
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists();

            if ($exists) {
                $fail('The process name has already been taken.');
            }
        };
    }
}

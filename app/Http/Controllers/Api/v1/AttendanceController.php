<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends ApiController
{
    public function __construct(private AttendanceService $attendanceService)
    {
        $this->middleware('permission:read attendance')->only(['index', 'show', 'monthlyReport']);
        $this->middleware('permission:write attendance')->only(['store', 'bulkStore']);
        $this->middleware('permission:modify attendance')->only(['update']);
        $this->middleware('permission:delete attendance')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $attendances = $this->attendanceService->list($request->all());

        return $this->paginated('Attendance records retrieved', AttendanceResource::collection($attendances), $attendances);
    }

    public function show(Attendance $attendance)
    {
        $attendance = $this->attendanceService->find($attendance->id);

        return $this->success('Attendance record retrieved', AttendanceResource::make($attendance));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'integer', 'in:1,2,3,4'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $attendance = $this->attendanceService->create($data);

        return $this->created('Attendance recorded', AttendanceResource::make($attendance));
    }

    public function bulkStore(Request $request)
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'entries.*.status' => ['required', 'integer', 'in:1,2,3,4'],
            'entries.*.check_in_time' => ['nullable', 'date_format:H:i'],
            'entries.*.check_out_time' => ['nullable', 'date_format:H:i'],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $attendances = $this->attendanceService->bulkCreate($data);

        return $this->created('Attendance recorded for '.count($attendances).' employee(s)', AttendanceResource::collection(collect($attendances)));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'integer', 'in:1,2,3,4'],
            'check_in_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'check_out_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $attendance = $this->attendanceService->update($attendance, $data);

        return $this->success('Attendance record updated', AttendanceResource::make($attendance));
    }

    public function destroy(Attendance $attendance)
    {
        $this->attendanceService->delete($attendance);

        return $this->success('Attendance record deleted');
    }

    public function monthlyReport(Request $request)
    {
        $data = $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2000'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $report = $this->attendanceService->monthlyReport((int) $data['month'], (int) $data['year'], $data);

        return $this->success('Monthly attendance report retrieved', $report);
    }
}

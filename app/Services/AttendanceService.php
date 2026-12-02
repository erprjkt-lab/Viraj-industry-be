<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Attendance::query()->with('employee');

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['department_id'])) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $filters['department_id']));
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('attendance_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('attendance_date', '<=', $filters['to_date']);
        }

        return $query->latest('attendance_date')->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Attendance
    {
        return Attendance::with('employee')->findOrFail($id);
    }

    public function create(array $data): Attendance
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        $attendance = Attendance::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'attendance_date' => $data['attendance_date']],
            $data
        );

        return $attendance->fresh('employee');
    }

    /**
     * Sheet-style entry: one date, many employees, each with their own status —
     * each line upserts on (employee_id, attendance_date) so re-submitting the
     * same day just corrects it instead of erroring on the unique constraint.
     */
    public function bulkCreate(array $data): array
    {
        $date = $data['attendance_date'];
        $createdBy = Auth::id();

        return DB::transaction(function () use ($data, $date, $createdBy) {
            $results = [];

            foreach ($data['entries'] as $entry) {
                $results[] = Attendance::updateOrCreate(
                    ['employee_id' => $entry['employee_id'], 'attendance_date' => $date],
                    [
                        'status' => $entry['status'],
                        'check_in_time' => $entry['check_in_time'] ?? null,
                        'check_out_time' => $entry['check_out_time'] ?? null,
                        'remarks' => $entry['remarks'] ?? null,
                        'created_by' => $createdBy,
                        'updated_by' => $createdBy,
                    ]
                );
            }

            return $results;
        });
    }

    public function update(Attendance $attendance, array $data): Attendance
    {
        $data['updated_by'] = Auth::id();

        $attendance->update($data);

        return $attendance->fresh('employee');
    }

    public function delete(Attendance $attendance): void
    {
        $attendance->delete();
    }

    /**
     * Per-employee day-by-day grid for a month: status_code per day
     * ("P"/"A"/"HD"/"L"), blank when nothing was marked — no holiday/weekly-off
     * auto-fill yet, that's a later version.
     */
    public function monthlyReport(int $month, int $year, array $filters = []): array
    {
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

        $employeeQuery = Employee::query()->with('department')->where('status', 'active');

        if (! empty($filters['department_id'])) {
            $employeeQuery->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['employee_id'])) {
            $employeeQuery->where('id', $filters['employee_id']);
        }

        $employees = $employeeQuery->get();

        $attendances = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->groupBy('employee_id');

        $report = $employees->map(function (Employee $employee) use ($attendances, $daysInMonth) {
            $records = $attendances->get($employee->id, collect())->keyBy(fn ($a) => $a->attendance_date->day);

            $days = [];
            $summary = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'leave' => 0, 'not_marked' => 0];

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $record = $records->get($day);
                $code = $record ? (Attendance::STATUS_CODES[$record->status] ?? '') : '';
                $days[(string) $day] = $code;

                match ($record?->status) {
                    Attendance::STATUS_PRESENT => $summary['present']++,
                    Attendance::STATUS_ABSENT => $summary['absent']++,
                    Attendance::STATUS_HALF_DAY => $summary['half_day']++,
                    Attendance::STATUS_LEAVE => $summary['leave']++,
                    default => $summary['not_marked']++,
                };
            }

            return [
                'employee_id' => $employee->id,
                'employee_name' => $employee->employee_name ?? $employee->name,
                'department_name' => $employee->department?->name,
                'days' => $days,
                'summary' => $summary,
            ];
        })->values()->all();

        return [
            'month' => $month,
            'year' => $year,
            'days_in_month' => $daysInMonth,
            'employees' => $report,
        ];
    }
}

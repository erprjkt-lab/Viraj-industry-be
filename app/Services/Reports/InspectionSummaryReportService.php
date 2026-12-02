<?php

namespace App\Services\Reports;

use App\Models\InspectionReading;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class InspectionSummaryReportService
{
    /**
     * Real pass/fail counts per inspection parameter, from inspection_readings.result.
     */
    public function get(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = DB::table('inspection_readings')
            ->join('inspection_parameters', 'inspection_parameters.id', '=', 'inspection_readings.parameter_id')
            ->select([
                'inspection_readings.parameter_id',
                'inspection_parameters.parameter as parameter_name',
                DB::raw('COUNT(*) as total_readings'),
                DB::raw('SUM(CASE WHEN inspection_readings.result = ' . InspectionReading::RESULT_PASS . ' THEN 1 ELSE 0 END) as pass_count'),
                DB::raw('SUM(CASE WHEN inspection_readings.result = ' . InspectionReading::RESULT_FAIL . ' THEN 1 ELSE 0 END) as fail_count'),
            ])
            ->groupBy('inspection_readings.parameter_id', 'inspection_parameters.parameter')
            ->orderByDesc('total_readings');

        if (! empty($filters['from_date'])) {
            $query->whereDate('inspection_readings.reading_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('inspection_readings.reading_date', '<=', $filters['to_date']);
        }

        $page = $query->paginate($perPage);

        $page->getCollection()->transform(function ($row) {
            $total = (int) $row->total_readings;
            $pass = (int) $row->pass_count;

            return [
                'parameter_id' => (int) $row->parameter_id,
                'parameter_name' => $row->parameter_name,
                'total_readings' => $total,
                'pass_count' => $pass,
                'fail_count' => (int) $row->fail_count,
                'pass_rate_percent' => $total > 0 ? round(($pass / $total) * 100, 2) : 0.0,
            ];
        });

        return $page;
    }
}

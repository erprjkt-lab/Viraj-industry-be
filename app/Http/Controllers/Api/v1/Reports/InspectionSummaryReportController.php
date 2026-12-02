<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\InspectionSummaryReportService;
use Illuminate\Http\Request;

class InspectionSummaryReportController extends ApiController
{
    public function __construct(private InspectionSummaryReportService $reportService)
    {
        $this->middleware('permission:read reports-production')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Inspection summary report retrieved', $rows);
    }
}

<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Models\Employee;
use App\Services\Reports\ProductionOutputReportService;
use Illuminate\Http\Request;

class ProductionOutputReportController extends ApiController
{
    public function __construct(private ProductionOutputReportService $reportService)
    {
        $this->middleware('permission:read reports-production')->only(['index']);
    }

    public function index(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();

        $filters = $request->only(['job_card_id', 'from_date', 'to_date']);
        $rows = $this->reportService->get($employee, $filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Production output report retrieved', $rows);
    }
}

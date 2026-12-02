<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Models\Employee;
use App\Services\Reports\SalesRegisterReportService;
use Illuminate\Http\Request;

class SalesRegisterReportController extends ApiController
{
    public function __construct(private SalesRegisterReportService $reportService)
    {
        $this->middleware('permission:read reports-sales')->only(['index']);
    }

    public function index(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();

        $filters = $request->only(['party_id', 'status', 'from_date', 'to_date']);
        $rows = $this->reportService->get($employee, $filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Sales register report retrieved', $rows);
    }
}

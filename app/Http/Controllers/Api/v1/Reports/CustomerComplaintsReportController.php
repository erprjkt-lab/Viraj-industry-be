<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\CustomerComplaintsReportService;
use Illuminate\Http\Request;

class CustomerComplaintsReportController extends ApiController
{
    public function __construct(private CustomerComplaintsReportService $reportService)
    {
        $this->middleware('permission:read reports-sales')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['party_id', 'status', 'from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Customer complaints report retrieved', $rows);
    }
}

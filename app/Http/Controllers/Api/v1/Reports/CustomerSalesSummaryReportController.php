<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\CustomerSalesSummaryReportService;
use Illuminate\Http\Request;

class CustomerSalesSummaryReportController extends ApiController
{
    public function __construct(private CustomerSalesSummaryReportService $reportService)
    {
        $this->middleware('permission:read reports-sales')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Customer sales summary report retrieved', $rows);
    }
}

<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\SupplierPerformanceReportService;
use Illuminate\Http\Request;

class SupplierPerformanceReportController extends ApiController
{
    public function __construct(private SupplierPerformanceReportService $reportService)
    {
        $this->middleware('permission:read reports-purchase')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Supplier performance report retrieved', $rows);
    }
}

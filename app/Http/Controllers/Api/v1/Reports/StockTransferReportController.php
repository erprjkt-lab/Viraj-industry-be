<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\StockTransferReportService;
use Illuminate\Http\Request;

class StockTransferReportController extends ApiController
{
    public function __construct(private StockTransferReportService $reportService)
    {
        $this->middleware('permission:read reports-inventory')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['from_location_id', 'to_location_id', 'from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Stock transfer report retrieved', $rows);
    }
}

<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\StockValuationReportService;
use Illuminate\Http\Request;

class StockValuationReportController extends ApiController
{
    public function __construct(private StockValuationReportService $reportService)
    {
        $this->middleware('permission:read reports-inventory')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'location_id']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Stock valuation report retrieved', $rows);
    }
}

<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\OpeningVsCurrentStockReportService;
use Illuminate\Http\Request;

class OpeningVsCurrentStockReportController extends ApiController
{
    public function __construct(private OpeningVsCurrentStockReportService $reportService)
    {
        $this->middleware('permission:read reports-inventory')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'location_id']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Opening vs current stock report retrieved', $rows);
    }
}

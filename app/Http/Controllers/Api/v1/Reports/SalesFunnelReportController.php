<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\SalesFunnelReportService;
use Illuminate\Http\Request;

class SalesFunnelReportController extends ApiController
{
    public function __construct(private SalesFunnelReportService $reportService)
    {
        $this->middleware('permission:read reports-sales')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['from_date', 'to_date']);
        $result = $this->reportService->get($filters);

        return $this->success('Sales funnel report retrieved', $result);
    }
}

<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\OrderFulfillmentReportService;
use Illuminate\Http\Request;

class OrderFulfillmentReportController extends ApiController
{
    public function __construct(private OrderFulfillmentReportService $reportService)
    {
        $this->middleware('permission:read reports-sales')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['party_id', 'status', 'from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Order fulfillment report retrieved', $rows);
    }
}

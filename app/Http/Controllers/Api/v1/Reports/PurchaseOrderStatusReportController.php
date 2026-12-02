<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\PurchaseOrderStatusReportService;
use Illuminate\Http\Request;

class PurchaseOrderStatusReportController extends ApiController
{
    public function __construct(private PurchaseOrderStatusReportService $reportService)
    {
        $this->middleware('permission:read reports-purchase')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['supplier_id', 'status', 'from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Purchase order status report retrieved', $rows);
    }
}

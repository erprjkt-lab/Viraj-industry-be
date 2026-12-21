<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\RejectionReportService;
use Illuminate\Http\Request;

class RejectionReportController extends ApiController
{
    public function __construct(private RejectionReportService $reportService)
    {
        $this->middleware('permission:read reports-production')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['job_card_id', 'item_id', 'review_status', 'from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginatedArray('Rejection report retrieved', $rows);
    }
}

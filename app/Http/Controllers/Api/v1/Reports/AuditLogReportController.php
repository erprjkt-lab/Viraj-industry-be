<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Services\Reports\AuditLogReportService;
use Illuminate\Http\Request;

class AuditLogReportController extends ApiController
{
    public function __construct(private AuditLogReportService $reportService)
    {
        $this->middleware('permission:read reports-hr')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['document_type', 'from_date', 'to_date']);
        $rows = $this->reportService->get(
            $filters,
            (int) $request->query('per_page', 20),
            (int) $request->query('page', 1)
        );

        return $this->paginatedArray('Audit log report retrieved', $rows);
    }
}

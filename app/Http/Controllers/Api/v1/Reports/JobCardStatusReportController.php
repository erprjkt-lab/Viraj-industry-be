<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Http\Resources\Reports\JobCardStatusReportResource;
use App\Models\Employee;
use App\Services\Reports\JobCardStatusReportService;
use Illuminate\Http\Request;

class JobCardStatusReportController extends ApiController
{
    public function __construct(private JobCardStatusReportService $reportService)
    {
        $this->middleware('permission:read reports-production')->only(['index']);
    }

    public function index(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();

        $filters = $request->only(['status', 'item_id', 'party_id', 'from_date', 'to_date', 'overdue_only']);
        $rows = $this->reportService->get($employee, $filters, (int) $request->query('per_page', 20));

        return $this->paginated('Job card status report retrieved', JobCardStatusReportResource::collection($rows), $rows);
    }
}

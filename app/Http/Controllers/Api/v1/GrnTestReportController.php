<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\GrnTestReportResource;
use App\Models\GrnItem;
use App\Models\GrnTestReport;
use App\Services\GrnTestReportService;
use Illuminate\Http\Request;

class GrnTestReportController extends ApiController
{
    public function __construct(private GrnTestReportService $grnTestReportService)
    {
        $this->middleware('permission:read grn-test-reports')->only(['index', 'show']);
        $this->middleware('permission:write grn-test-reports')->only(['store']);
        $this->middleware('permission:modify grn-test-reports')->only(['update']);
        $this->middleware('permission:delete grn-test-reports')->only(['destroy']);
        $this->middleware('permission:approve grn-test-reports')->only(['approve']);
    }

    public function index(Request $request, GrnItem $grnItem)
    {
        $reports = $this->grnTestReportService->getGrnTestReports($grnItem->id, (int) $request->query('per_page', 15));

        return $this->paginated('Test reports retrieved', GrnTestReportResource::collection($reports), $reports);
    }

    public function store(Request $request, GrnItem $grnItem)
    {
        $report = $this->grnTestReportService->createGrnTestReport($grnItem->id, $this->validated($request));

        return $this->created('Test report created', GrnTestReportResource::make($report));
    }

    public function show(GrnTestReport $testReport)
    {
        $testReport = $this->grnTestReportService->getGrnTestReportById($testReport->id);

        return $this->success('Test report retrieved', GrnTestReportResource::make($testReport));
    }

    public function update(Request $request, GrnTestReport $testReport)
    {
        $report = $this->grnTestReportService->updateGrnTestReport($testReport->id, $this->validated($request));

        return $this->success('Test report updated', GrnTestReportResource::make($report));
    }

    public function destroy(GrnTestReport $testReport)
    {
        $this->grnTestReportService->deleteGrnTestReport($testReport->id);

        return $this->success('Test report deleted');
    }

    public function approve(GrnTestReport $testReport)
    {
        $report = $this->grnTestReportService->approveGrnTestReport($testReport->id);

        return $this->success('Test report approved', GrnTestReportResource::make($report));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'batch_no' => ['nullable', 'string', 'max:100'],
            'heat_no' => ['nullable', 'string', 'max:100'],
            'testing_agency' => ['nullable', 'string', 'max:150'],
            'test_type' => ['nullable', 'string', 'max:100'],
            'sample_qty' => ['nullable', 'numeric', 'min:0'],
            'test_report_no' => ['nullable', 'string', 'max:100'],
            'test_result' => ['nullable', 'string', 'max:100'],
            'inspector_name' => ['nullable', 'string', 'max:150'],
            'certificate_file' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
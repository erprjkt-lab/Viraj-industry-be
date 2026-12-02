<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\Employee;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    public function __construct(private DashboardService $dashboardService)
    {
        $this->middleware('permission:read dashboard')->only(['index']);
    }

    public function index(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();

        $registry = [
            'low_stock' => [
                'permission' => 'read stock',
                'resolve' => fn () => $this->dashboardService->lowStock(),
            ],
            'pending_qc' => [
                'permission' => 'read grn',
                'resolve' => fn () => $this->dashboardService->pendingQc($employee),
            ],
            'job_card_stages' => [
                'permission' => 'read job-cards',
                'resolve' => fn () => $this->dashboardService->jobCardStages($employee),
            ],
            'overdue_jobs' => [
                'permission' => 'read job-cards',
                'resolve' => fn () => $this->dashboardService->overdueJobs($employee),
            ],
            'pending_deliveries' => [
                'permission' => 'read sales-orders',
                'resolve' => fn () => $this->dashboardService->pendingDeliveries($employee),
            ],
        ];

        $widgets = [];
        foreach ($registry as $key => $widget) {
            if ($employee->can($widget['permission'])) {
                $widgets[$key] = $widget['resolve']();
            }
        }

        return $this->success('Dashboard widgets retrieved', ['widgets' => $widgets]);
    }
}

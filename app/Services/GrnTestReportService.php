<?php

namespace App\Services;

use App\Models\GrnTestReport;
use App\Repositories\GrnTestReportRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class GrnTestReportService
{
    public function __construct(protected GrnTestReportRepository $repo)
    {
    }

    public function getGrnTestReports(int $grnItemId, int $perPage = 15): LengthAwarePaginator
    {
        $this->repo->findGrnItem($grnItemId);

        return $this->repo->findByGrnItem($grnItemId, $perPage);
    }

    public function getGrnTestReportById(int $id): GrnTestReport
    {
        return $this->repo->findById($id);
    }

    public function createGrnTestReport(int $grnItemId, array $data): GrnTestReport
    {
        $this->repo->findGrnItem($grnItemId);

        return $this->repo->create(array_merge($data, [
            'grn_item_id' => $grnItemId,
            'status' => GrnTestReport::STATUS_PENDING,
            'created_by' => Auth::id(),
        ]));
    }

    public function updateGrnTestReport(int $id, array $data): GrnTestReport
    {
        $report = $this->repo->findById($id);
        $this->assertPending($report);

        return $this->repo->update($id, array_merge($data, ['updated_by' => Auth::id()]));
    }

    public function deleteGrnTestReport(int $id): void
    {
        $report = $this->repo->findById($id);
        $this->assertPending($report);
        $this->repo->delete($id);
    }

    public function approveGrnTestReport(int $id): GrnTestReport
    {
        $report = $this->repo->findById($id);

        if ($report->status === GrnTestReport::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'This test report is already approved.',
            ]);
        }

        return $this->repo->update($id, [
            'status' => GrnTestReport::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);
    }

    protected function assertPending(GrnTestReport $report): void
    {
        if ($report->status === GrnTestReport::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Approved test reports cannot be changed.',
            ]);
        }
    }
}
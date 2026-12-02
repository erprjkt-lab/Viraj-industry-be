<?php

namespace App\Services;

use App\Models\GrnItem;
use App\Models\InspectionParameter;
use App\Models\InspectionReport;
use App\Models\JobCard;
use App\Models\Process;
use App\Repositories\InspectionReportRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InspectionReportService
{
    public function __construct(
        protected InspectionReportRepository $repo,
        protected InspectionReadingService $inspectionReadingService
    ) {
    }

    public function createReport(int $jobCardId, array $data): InspectionReport
    {
        $jobCard = JobCard::findOrFail($jobCardId);
        $reportType = $data['report_type'] ?? InspectionReport::REPORT_TYPE_FINAL;

        if ($reportType === InspectionReport::REPORT_TYPE_FINAL) {
            $process = Process::findOrFail($data['process_id']);

            if (! $process->inspection_required) {
                throw ValidationException::withMessages([
                    'process_id' => 'This process is not marked as requiring inspection. A Final Inspection Report (FIR) can only be created against a process with inspection_required enabled — use IPR (report_type: 1) for other steps.',
                ]);
            }
        }

        $readings = $data['readings'] ?? [];
        unset($data['readings']);
        $data['ok_qty'] = $data['ok_qty'] ?? 0;
        $data['rejected_qty'] = $data['rejected_qty'] ?? 0;

        return DB::transaction(function () use ($jobCard, $data, $readings, $reportType) {
            $report = $this->repo->create(array_merge($data, [
                'report_type' => $reportType,
                'job_card_id' => $jobCard->id,
                'item_id' => $jobCard->item_id,
                'report_date' => $data['report_date'] ?? now()->toDateString(),
                'status' => InspectionReport::STATUS_SUBMITTED,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]));

            foreach ($readings as $reading) {
                $this->inspectionReadingService->addReading($report->id, $reading);
            }

            return $this->repo->findById($report->id);
        });
    }

    public function createIncomingReport(int $grnItemId, array $data): InspectionReport
    {
        $grnItem = GrnItem::findOrFail($grnItemId);
        $readings = $data['readings'] ?? [];
        unset($data['readings']);
        $data['ok_qty'] = $data['ok_qty'] ?? 0;
        $data['rejected_qty'] = $data['rejected_qty'] ?? 0;

        return DB::transaction(function () use ($grnItem, $data, $readings) {
            $report = $this->repo->create(array_merge($data, [
                'report_type' => InspectionReport::REPORT_TYPE_INCOMING,
                'grn_id' => $grnItem->grn_id,
                'grn_item_id' => $grnItem->id,
                'item_id' => $grnItem->item_id,
                'report_date' => $data['report_date'] ?? now()->toDateString(),
                'status' => InspectionReport::STATUS_SUBMITTED,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]));

            foreach ($readings as $reading) {
                $this->inspectionReadingService->addReading($report->id, $reading);
            }

            return $this->repo->findById($report->id);
        });
    }

    public function getReportById(int $id): InspectionReport
    {
        return $this->repo->findById($id);
    }

    public function getReportsForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    public function getReportsForGrnItem(int $grnItemId)
    {
        return $this->repo->findByGrnItem($grnItemId);
    }

    /**
     * In-progress job cards flattened one row per route process, scoped to a
     * single report type (IPR/FIR) — only rows where this item/process actually
     * has an inspection parameter defined for that control method, mirroring
     * getFillableParameters()'s own match rule so a row is never shown here that
     * would then have nothing to fill in. report_count (not a single status) is
     * included since a process can have multiple reports filed against it.
     *
     * FIR only ever considers each job card's LAST route step (the finished-
     * goods inspection point) — IPR considers every step, since in-process
     * inspection happens along the way, not just at the end.
     *
     * @return array<int, array>
     */
    public function getWorklist(int $reportType): array
    {
        $controlMethod = InspectionReport::CONTROL_METHOD_BY_TYPE[$reportType] ?? null;

        if (! $controlMethod) {
            throw ValidationException::withMessages([
                'report_type' => 'Invalid report_type.',
            ]);
        }

        $jobCards = JobCard::with(['item:id,item_name', 'routes.process'])
            ->where('status', JobCard::STATUS_IN_PROGRESS)
            ->orderBy('job_card_date')
            ->get();

        $itemIds = $jobCards->pluck('item_id')->unique()->values();

        // "item_id-process_id" => true, for an O(1) applicability check per row.
        $applicablePairs = InspectionParameter::query()
            ->whereIn('item_id', $itemIds)
            ->where('control_method', $controlMethod)
            ->whereNotNull('process_id')
            ->get(['item_id', 'process_id'])
            ->map(fn ($p) => "{$p->item_id}-{$p->process_id}")
            ->flip();

        $reportCounts = InspectionReport::query()
            ->whereIn('job_card_id', $jobCards->pluck('id'))
            ->where('report_type', $reportType)
            ->selectRaw('job_card_id, process_id, COUNT(*) as total')
            ->groupBy('job_card_id', 'process_id')
            ->get()
            ->keyBy(fn ($r) => "{$r->job_card_id}-{$r->process_id}");

        $rows = [];

        foreach ($jobCards as $jobCard) {
            $routes = $jobCard->routes->sortBy('sequence_no');

            if ($reportType === InspectionReport::REPORT_TYPE_FINAL) {
                $routes = $routes->last() ? collect([$routes->last()]) : collect();
            }

            foreach ($routes as $route) {
                $pairKey = "{$jobCard->item_id}-{$route->process_id}";

                if (! $applicablePairs->has($pairKey)) {
                    continue;
                }

                $rows[] = [
                    'job_card_id' => $jobCard->id,
                    'job_card_number' => $jobCard->job_card_number,
                    'item_id' => $jobCard->item_id,
                    'item_name' => $jobCard->item?->item_name,
                    'process_id' => $route->process_id,
                    'process_name' => $route->process?->process_name,
                    'sequence_no' => (int) $route->sequence_no,
                    'report_count' => (int) ($reportCounts->get("{$jobCard->id}-{$route->process_id}")?->total ?? 0),
                ];
            }
        }

        return $rows;
    }

    public function getFillableParameters(int $reportId)
    {
        $report = $this->repo->findById($reportId);
        $controlMethod = InspectionReport::CONTROL_METHOD_BY_TYPE[$report->report_type] ?? null;

        $query = InspectionParameter::query()
            ->where('item_id', $report->item_id)
            ->where('control_method', $controlMethod);

        if ($report->process_id) {
            $query->where('process_id', $report->process_id);
        }

        return $query->get();
    }

    public function approve(int $id): InspectionReport
    {
        $report = $this->repo->findById($id);

        if ($report->status !== InspectionReport::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => 'Only a submitted inspection report can be approved.',
            ]);
        }

        return $this->repo->update($id, [
            'status' => InspectionReport::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'updated_by' => Auth::id(),
        ]);
    }
}

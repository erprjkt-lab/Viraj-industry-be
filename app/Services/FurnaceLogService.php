<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\MaintenanceLog;
use App\Repositories\FurnaceLogItemRepository;
use App\Repositories\FurnaceLogRepository;
use App\Repositories\JobCardMovementRepository;
use App\Repositories\ProcessLogRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FurnaceLogService
{
    public function __construct(
        protected FurnaceLogRepository $repo,
        protected FurnaceLogItemRepository $itemRepo,
        protected JobCardMovementRepository $movementRepo,
        protected ProcessLogRepository $processLogRepo,
    ) {
    }

    // In-progress job cards for this item that still have regular qty waiting at
    // their "Pouring" step. Total is what was accepted into Pouring (or ordered_qty
    // when Pouring is the first step); poured is everything already logged there.
    // ponytail: the step is found by name, add a process flag if names start to vary.
    public function getPouringStatus(int $itemId): array
    {
        $jobCards = JobCard::with('routes.process')
            ->where('item_id', $itemId)
            ->where('status', JobCard::STATUS_IN_PROGRESS)
            ->orderBy('id')
            ->get();

        return $jobCards->map(function (JobCard $jobCard) {
            $pouring = $jobCard->routes->first(
                fn ($step) => strcasecmp(trim((string) $step->process?->process_name), 'pouring') === 0
            );

            if (! $pouring) {
                return null;
            }

            $isFirstStep = (int) $pouring->sequence_no === (int) $jobCard->routes->min('sequence_no');
            $total = $isFirstStep
                ? (float) $jobCard->ordered_qty
                : $this->movementRepo->sumAcceptedForLoggingByBucket($jobCard->id, (int) $pouring->process_id)['regular'];

            $logged = $this->processLogRepo->sumByProcessAndBucket($jobCard->id, (int) $pouring->process_id)['regular'];
            $poured = $logged['ok'] + $logged['rejected'] + $logged['bypassed'];
            $pending = round($total - $poured, 3);

            if ($pending <= 0.001) {
                return null;
            }

            return [
                'job_card_id' => $jobCard->id,
                'job_card_no' => $jobCard->job_card_number,
                'total_qty' => round($total, 3),
                'poured_qty' => round($poured, 3),
                'pending_qty' => $pending,
            ];
        })->filter()->values()->all();
    }

    /**
     * Heats a machine has run on the furnace log sheet. The "since" count
     * resets each time a maintenance on that machine is finished (completed or
     * approved), and is per machine -- one furnace's service never touches
     * another furnace's count.
     */
    public function getHeatCount(int $furnaceId): array
    {
        $lastMaintenance = MaintenanceLog::where('machine_id', $furnaceId)
            ->whereIn('status', [MaintenanceLog::STATUS_COMPLETED, MaintenanceLog::STATUS_APPROVED])
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->first();

        $lifetimeTotal = $this->repo->lifetimeHeatCount($furnaceId);
        $heatsSinceMaintenance = $lastMaintenance
            ? $this->repo->heatCountSince($furnaceId, $lastMaintenance->completed_at)
            : $lifetimeTotal;

        return [
            'furnace_id' => $furnaceId,
            'lifetime_total' => $lifetimeTotal,
            'last_maintenance_completed_at' => $lastMaintenance?->completed_at?->toISOString(),
            'heats_since_maintenance' => $heatsSinceMaintenance,
        ];
    }

    /** Heats since the machine's last finished maintenance -- what a new
     *  maintenance log snapshots as its heat_count. */
    public function heatsSinceMaintenance(int $machineId): int
    {
        return $this->getHeatCount($machineId)['heats_since_maintenance'];
    }

    public function getLogs(int $perPage, ?string $search, ?int $furnaceId, ?string $dateFrom, ?string $dateTo)
    {
        return $this->repo->paginate($perPage, $search, $furnaceId, $dateFrom, $dateTo);
    }

    /**
     * Heats for the combined "selected heats" print, in sheet order: by day,
     * then furnace, then the heat's place on that day's sheet.
     */
    public function getHeatsForPrint(array $itemIds)
    {
        return $this->itemRepo->findForPrint($itemIds)
            ->sortBy(fn ($heat) => [
                $heat->furnaceLog->log_date?->format('Y-m-d') ?? '',
                mb_strtolower((string) $heat->furnaceLog->furnace?->item_name),
                $heat->furnace_log_id,
                $heat->sequence_no ?? $heat->sr_no ?? 0,
                $heat->id,
            ])
            ->values();
    }

    public function getLogById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function createLog(array $data)
    {
        return DB::transaction(function () use ($data) {
            $rows = $data['items'] ?? [];
            unset($data['items']);

            $data['created_by'] = Auth::id();
            $log = $this->repo->create($data);

            foreach ($rows as $index => $row) {
                $lines = $this->rowLines($row);
                $heat = $this->itemRepo->create($this->rowPayload($row, $index, $lines) + [
                    'furnace_log_id' => $log->id,
                    'created_by' => Auth::id(),
                ]);
                $this->itemRepo->syncLines($heat->id, $lines);
            }

            return $this->repo->findById($log->id);
        });
    }

    public function updateLog(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $rows = $data['items'] ?? null;
            unset($data['items']);

            $data['updated_by'] = Auth::id();
            $this->repo->update($id, $data);

            if ($rows !== null) {
                foreach ($rows as $index => $row) {
                    $lines = $this->rowLines($row);
                    $payload = $this->rowPayload($row, $index, $lines);

                    if (! empty($row['id'])) {
                        $payload['updated_by'] = Auth::id();
                        $heat = $this->itemRepo->update($row['id'], $payload);
                    } else {
                        $payload['furnace_log_id'] = $id;
                        $payload['created_by'] = Auth::id();
                        $heat = $this->itemRepo->create($payload);
                    }

                    $this->itemRepo->syncLines($heat->id, $lines);
                }
            }

            return $this->repo->findById($id);
        });
    }

    public function deleteLog(int $id)
    {
        return $this->repo->delete($id);
    }

    public function deleteLogItem(int $furnaceLogId, int $itemId)
    {
        $this->itemRepo->delete($itemId);

        return $this->repo->findById($furnaceLogId);
    }

    /**
     * The items a heat was poured into. Taken from `lines` when sent; an older
     * client that sends a single item_id / heat_code / mould_box_nos gets that
     * as the only row. Rows with nothing filled in are dropped.
     */
    private function rowLines(array $row): array
    {
        $lines = isset($row['lines']) && is_array($row['lines'])
            ? $row['lines']
            : [[
                'item_id' => $row['item_id'] ?? null,
                'heat_code' => $row['heat_code'] ?? null,
                'mould_box_nos' => $row['mould_box_nos'] ?? null,
            ]];

        $text = fn ($value) => filled($value) ? trim((string) $value) : null;

        return collect($lines)
            ->map(fn ($line) => [
                'item_id' => $line['item_id'] ?? null,
                'heat_code' => $text($line['heat_code'] ?? null),
                'mould_box_nos' => $text($line['mould_box_nos'] ?? null),
            ])
            ->filter(fn ($line) => $line['item_id'] !== null || $line['heat_code'] !== null || $line['mould_box_nos'] !== null)
            ->values()
            ->all();
    }

    /** The heat's own columns; item_id / heat_code / mould_box_nos mirror its first item row. */
    private function rowPayload(array $row, int $index, array $lines): array
    {
        $first = $lines[0] ?? [];

        return [
            'sr_no' => $row['sr_no'] ?? $index + 1,
            'item_id' => $first['item_id'] ?? null,
            'heat_code' => $first['heat_code'] ?? null,
            'melting_scrap_pct' => $row['melting_scrap_pct'] ?? null,
            'melting_foundry_return_pct' => $row['melting_foundry_return_pct'] ?? null,
            'melting_ms_kg' => $row['melting_ms_kg'] ?? null,
            'melting_c' => $row['melting_c'] ?? null,
            'melting_si' => $row['melting_si'] ?? null,
            'melting_mn' => $row['melting_mn'] ?? null,
            'furnace_temp' => $row['furnace_temp'] ?? null,
            'ce_meter' => $row['ce_meter'] ?? null,
            'ce_c' => $row['ce_c'] ?? null,
            'ce_si' => $row['ce_si'] ?? null,
            'ce_h' => $row['ce_h'] ?? null,
            'mould_box_nos' => $first['mould_box_nos'] ?? null,
            'remarks' => $row['remarks'] ?? null,
            'loading_time' => $row['loading_time'] ?? null,
            'heating_time' => $row['heating_time'] ?? null,
            'pouring_time' => $row['pouring_time'] ?? null,
            'sequence_no' => $row['sequence_no'] ?? $index,
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Process;
use App\Repositories\ItemProcessRouteRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ItemProcessRouteService
{
    protected ItemProcessRouteRepository $repo;

    public function __construct(ItemProcessRouteRepository $repo)
    {
        $this->repo = $repo;
    }

    public function getActiveRoute(int $itemId)
    {
        return $this->repo->findActiveByItem($itemId);
    }

    public function defineRoute(int $itemId, array $steps)
    {
        $processes = Process::whereIn('id', array_column($steps, 'process_id'))
            ->where('status', 1)
            ->pluck('cycle_time', 'id');

        foreach ($steps as $step) {
            if (! $processes->has($step['process_id'])) {
                throw ValidationException::withMessages([
                    'steps' => "process_id {$step['process_id']} is not an active process.",
                ]);
            }
        }

        $userId = Auth::id();
        $now = now();

        $rows = [];
        foreach (array_values($steps) as $index => $step) {
            $rows[] = [
                'item_id' => $itemId,
                'process_id' => $step['process_id'],
                'sequence_no' => $index + 1,
                'cycle_time_seconds' => $step['cycle_time_seconds'] ?? $processes->get($step['process_id']),
                'cavity' => max(1, (int) ($step['cavity'] ?? 1)),
                'is_optional' => $step['is_optional'] ?? false,
                'status' => 1,
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $this->repo->replaceActiveRoute($itemId, $rows);
    }

    public function removeRoute(int $itemId)
    {
        return $this->repo->deactivateRoute($itemId);
    }
}

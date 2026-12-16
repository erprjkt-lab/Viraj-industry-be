<?php

namespace App\Services;

use App\Repositories\ItemCostingItemRepository;
use App\Repositories\ItemCostingRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ItemCostingService
{
    public function __construct(
        protected ItemCostingRepository $repo,
        protected ItemCostingItemRepository $itemRepo,
    ) {
    }

    public function getCostings(int $perPage, ?string $search, ?int $itemId)
    {
        return $this->repo->paginate($perPage, $search, $itemId);
    }

    public function getCostingById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function createCosting(array $data)
    {
        return DB::transaction(function () use ($data) {
            $rows = $data['items'] ?? [];
            unset($data['items']);

            $data['created_by'] = Auth::id();
            $costing = $this->repo->create($data);

            foreach ($rows as $index => $row) {
                $formulaType = $row['formula_type'] ?? 'standard';
                $batch = $row['batch'] ?? $costing->batch;
                $rate2 = $row['rate2'] ?? 0;

                $this->itemRepo->create([
                    'costing_id' => $costing->id,
                    'material_name' => $row['material_name'],
                    'formula_type' => $formulaType,
                    'rate' => $row['rate'],
                    'rate2' => $rate2,
                    'batch' => $batch,
                    'use_material' => $row['use_material'],
                    'costing' => $this->calculateRowCosting($formulaType, $row['rate'], $rate2, $row['use_material'], $batch),
                    'sequence_no' => $row['sequence_no'] ?? $index,
                    'created_by' => Auth::id(),
                ]);
            }

            $this->recalculateTotals($costing->id);

            return $this->repo->findById($costing->id);
        });
    }

    public function updateCosting(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $rows = $data['items'] ?? null;
            unset($data['items']);

            $data['updated_by'] = Auth::id();
            $costing = $this->repo->update($id, $data);

            if ($rows !== null) {
                foreach ($rows as $index => $row) {
                    $formulaType = $row['formula_type'] ?? 'standard';
                    $batch = $row['batch'] ?? $costing->batch;
                    $rate2 = $row['rate2'] ?? 0;
                    $payload = [
                        'costing_id' => $id,
                        'material_name' => $row['material_name'],
                        'formula_type' => $formulaType,
                        'rate' => $row['rate'],
                        'rate2' => $rate2,
                        'batch' => $batch,
                        'use_material' => $row['use_material'],
                        'costing' => $this->calculateRowCosting($formulaType, $row['rate'], $rate2, $row['use_material'], $batch),
                        'sequence_no' => $row['sequence_no'] ?? $index,
                    ];

                    if (! empty($row['id'])) {
                        $payload['updated_by'] = Auth::id();
                        $this->itemRepo->update($row['id'], $payload);
                    } else {
                        $payload['created_by'] = Auth::id();
                        $this->itemRepo->create($payload);
                    }
                }
            }

            $this->recalculateTotals($id);

            return $this->repo->findById($id);
        });
    }

    public function deleteCosting(int $id)
    {
        return $this->repo->delete($id);
    }

    public function deleteCostingItem(int $costingId, int $itemId)
    {
        return DB::transaction(function () use ($costingId, $itemId) {
            $this->itemRepo->delete($itemId);
            $this->recalculateTotals($costingId);

            return $this->repo->findById($costingId);
        });
    }

    /**
     * Mirrors the material costing sheet (e.g. PLATE D-2610/6050):
     * - standard: generic material rows (LIGHT, CARBON, SILICON, MANGENSE, ANOCLEAN, SLAG,
     *   BANTONITTE, LUSTER, ...) -> rate * use_material / batch
     * - manual: flat entered rows (SCRAP/IRON CHIPS, LABOUR, CLEAN COST, TRANSPORT,
     *   OFFICE CHARGE, AMINE GAS, GRINDER, COLD CORE, ...) -> rate as-is
     * - scrap_burn: SCRAP BURN row -> (rate * use_material / batch) - rate2, where rate2 is
     *   the scrap row's base rate
     * - runner: RUNNER row -> (rate * rate2) / 12.6, where rate2 is the LIGHT row's costing
     * - casting_price: CASTING PRICE row -> ((rate * use_material / batch) * rate2) / 8.96
     */
    private function calculateRowCosting(string $formulaType, $rate, $rate2, $useMaterial, $batch): float
    {
        $rate = (float) $rate;
        $rate2 = (float) $rate2;
        $useMaterial = (float) $useMaterial;
        $batch = (float) $batch;
        $hasBatch = $batch != 0.0;

        return match ($formulaType) {
            'manual' => round($rate, 6),
            'scrap_burn' => $hasBatch ? round(($rate * $useMaterial / $batch) - $rate2, 6) : round(-$rate2, 6),
            'runner' => round(($rate * $rate2) / 12.6, 6),
            'casting_price' => $hasBatch ? round((($rate * $useMaterial / $batch) * $rate2) / 8.96, 6) : 0.0,
            default => $hasBatch ? round($rate * $useMaterial / $batch, 6) : 0.0,
        };
    }

    private function recalculateTotals(int $costingId): void
    {
        $costing = $this->repo->findById($costingId);
        $totalCost = $this->itemRepo->findByCosting($costingId)->sum('costing');

        $this->repo->update($costingId, [
            'total_cost' => $totalCost,
            'difference' => round($totalCost - (float) $costing->casting_price, 6),
        ]);
    }
}

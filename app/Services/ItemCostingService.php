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
                $this->itemRepo->create([
                    'costing_id' => $costing->id,
                    'material_name' => $row['material_name'],
                    'rate' => $row['rate'],
                    'batch' => $row['batch'] ?? $costing->batch,
                    'use_material' => $row['use_material'],
                    'costing' => $this->calculateRowCosting($row['rate'], $row['use_material'], $row['batch'] ?? $costing->batch),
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
                    $batch = $row['batch'] ?? $costing->batch;
                    $payload = [
                        'costing_id' => $id,
                        'material_name' => $row['material_name'],
                        'rate' => $row['rate'],
                        'batch' => $batch,
                        'use_material' => $row['use_material'],
                        'costing' => $this->calculateRowCosting($row['rate'], $row['use_material'], $batch),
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

    private function calculateRowCosting($rate, $useMaterial, $batch): float
    {
        if (empty($batch) || (float) $batch == 0.0) {
            return 0.0;
        }

        return round(((float) $rate) * ((float) $useMaterial) / ((float) $batch), 6);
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

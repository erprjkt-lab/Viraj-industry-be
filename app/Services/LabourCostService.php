<?php

namespace App\Services;

use App\Repositories\LabourCostRepository;
use Illuminate\Support\Facades\Auth;

class LabourCostService
{
    protected LabourCostRepository $repo;

    public function __construct(LabourCostRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createLabourCost(array $data)
    {
        $data['created_by'] = Auth::id();
        $data['cost_per_kg'] = $this->calculateCostPerKg($data['total_salary'], $data['total_casting']);

        return $this->repo->create($data);
    }

    public function getLabourCosts(int $perPage = 15, ?string $search = null, ?int $year = null, ?string $month = null)
    {
        return $this->repo->findAll($perPage, $search, $year, $month);
    }

    public function getLabourCostById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateLabourCost(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        if (array_key_exists('total_salary', $data) || array_key_exists('total_casting', $data)) {
            $existing = $this->repo->findById($id);
            $totalSalary = $data['total_salary'] ?? $existing->total_salary;
            $totalCasting = $data['total_casting'] ?? $existing->total_casting;
            $data['cost_per_kg'] = $this->calculateCostPerKg($totalSalary, $totalCasting);
        }

        return $this->repo->update($id, $data);
    }

    public function deleteLabourCost(int $id)
    {
        return $this->repo->delete($id);
    }

    private function calculateCostPerKg($totalSalary, $totalCasting): ?float
    {
        if (empty($totalCasting) || (float) $totalCasting == 0.0) {
            return null;
        }

        return round(((float) $totalSalary) / ((float) $totalCasting), 6);
    }
}

<?php

namespace App\Services;

use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class DesignationService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Designation::query()->with('department');

        if (! empty($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where('name', 'like', "%{$search}%");
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Designation
    {
        return Designation::with('department')->findOrFail($id);
    }

    public function create(array $data): Designation
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return Designation::create($data);
    }

    public function update(Designation $designation, array $data): Designation
    {
        $data['updated_by'] = Auth::id();

        $designation->update($data);

        return $designation->fresh()->load('department');
    }

    public function isInUse(Designation $designation): bool
    {
        return Employee::where('designation_id', $designation->id)->exists();
    }

    public function delete(Designation $designation): void
    {
        $designation->delete();
    }
}

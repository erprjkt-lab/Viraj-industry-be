<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class DepartmentService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Department::query();

        if (! empty($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where('name', 'like', "%{$search}%");
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Department
    {
        return Department::findOrFail($id);
    }

    public function create(array $data): Department
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return Department::create($data);
    }

    public function update(Department $department, array $data): Department
    {
        $data['updated_by'] = Auth::id();

        $department->update($data);

        return $department->fresh();
    }

    public function isInUse(Department $department): bool
    {
        return Employee::where('department_id', $department->id)->exists();
    }

    public function delete(Department $department): void
    {
        $department->delete();
    }
}

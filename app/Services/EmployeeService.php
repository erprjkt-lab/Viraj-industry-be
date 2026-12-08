<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmployeeService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Employee::query()->with(['roles', 'department', 'designation', 'shift']);

        if (! empty($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['department_id'] ?? null)) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Employee
    {
        return Employee::with(['roles', 'department', 'designation', 'shift'])->findOrFail($id);
    }

    public function create(array $data): Employee
    {
        if (! empty($data['password'] ?? null)) {
            $data['password'] = Hash::make($data['password']);
        }

        if (empty($data['employee_code'] ?? null)) {
            $data['employee_code'] = 'EMP-' . str_pad((string) (Employee::count() + 1), 4, '0', STR_PAD_LEFT);
        }

        if (empty($data['username'] ?? null)) {
            $data['username'] = $this->generateUsername($data);
        }

        foreach (['branch', 'department_id', 'designation_id', 'shift_id'] as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return Employee::create($data);
    }

    public function update(Employee $employee, array $data): Employee
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        foreach (['branch', 'department_id', 'designation_id', 'shift_id'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $data[$field] = 0;
            }
        }

        $data['updated_by'] = Auth::id();

        $employee->update($data);

        return $employee->fresh()->load(['roles', 'department', 'designation', 'shift']);
    }

    public function delete(Employee $employee): void
    {
        $employee->delete();
    }

    private function generateUsername(array $data): string
    {
        $source = $data['email'] ?? $data['name'] ?? 'employee';
        $base = Str::slug(Str::before($source, '@'), '.');
        $base = $base !== '' ? $base : 'employee';

        $username = $base;
        $suffix = 1;

        while (Employee::where('username', $username)->exists()) {
            $username = $base . $suffix;
            $suffix++;
        }

        return $username;
    }
}

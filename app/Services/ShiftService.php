<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class ShiftService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Shift::query();

        if (! empty($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where('shift_name', 'like', "%{$search}%");
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Shift
    {
        return Shift::findOrFail($id);
    }

    public function create(array $data): Shift
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return Shift::create($data);
    }

    public function update(Shift $shift, array $data): Shift
    {
        $data['updated_by'] = Auth::id();

        $shift->update($data);

        return $shift->fresh();
    }

    public function isInUse(Shift $shift): bool
    {
        return Employee::where('shift_id', $shift->id)->exists();
    }

    public function delete(Shift $shift): void
    {
        $shift->delete();
    }
}

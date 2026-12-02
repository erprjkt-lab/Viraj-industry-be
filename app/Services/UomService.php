<?php

namespace App\Services;

use App\Models\Uom;
use Illuminate\Database\Eloquent\Collection;

class UomService
{
    public function list(?string $search = null): Collection
    {
        return Uom::query()
            ->when(! empty($search), fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->get();
    }

    public function find(int $id): Uom
    {
        return Uom::findOrFail($id);
    }
}

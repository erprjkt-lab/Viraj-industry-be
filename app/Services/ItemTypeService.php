<?php

namespace App\Services;

use App\Models\ItemType;
use Illuminate\Database\Eloquent\Collection;

class ItemTypeService
{
    public function list(): Collection
    {
        return ItemType::orderBy('id')->get();
    }

    public function find(int $id): ItemType
    {
        return ItemType::findOrFail($id);
    }
}

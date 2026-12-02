<?php

namespace App\Services;

use App\Models\ItemMaster;
use App\Repositories\ItemRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ItemService
{
    protected ItemRepository $repo;

    public function __construct(ItemRepository $repo)
    {
        $this->repo = $repo;
    }

    protected const NULLABLE_INTEGER_FIELDS = ['category_id', 'uom_id', 'alternate_uom_id', 'party_id', 'material_grade'];

    public function createItem(array $data, int $itemType)
    {
        $data['item_type'] = $itemType;
        $data['created_by'] = Auth::id();

        if (empty($data['item_code'])) {
            $data['item_code'] = $this->generateItemCode($itemType);
        }

        foreach (self::NULLABLE_INTEGER_FIELDS as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        return $this->repo->create($data);
    }

    protected function generateItemCode(int $itemType): string
    {
        $prefix = ItemMaster::CODE_PREFIXES[$itemType] ?? 'IT';

        $codes = DB::table('item_master')
            ->where('item_code', 'like', $prefix . '%')
            ->pluck('item_code');

        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';
        $max = 0;
        foreach ($codes as $code) {
            if (preg_match($pattern, (string) $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $prefix . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    public function getItemsByType(int $itemType, int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAll($itemType, $perPage, $search);
    }

    public function getItemsByTypes(array $itemTypes, int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAllByTypes($itemTypes, $perPage, $search);
    }

    public function getItemById(int $itemType, int $id)
    {
        return $this->repo->findById($id, $itemType);
    }

    public function updateItem(int $itemType, int $id, array $data)
    {
        foreach (self::NULLABLE_INTEGER_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $data[$field] = 0;
            }
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $itemType);
    }

    public function deleteItem(int $itemType, int $id)
    {
        return $this->repo->delete($id, $itemType);
    }
}

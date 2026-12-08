<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemResource;
use App\Models\ItemMaster;
use App\Services\ItemService;
use Illuminate\Http\Request;

class ItemController extends ApiController
{
    // query/display name -> ItemMaster TYPE_* constant
    protected const TYPE_MAP = [
        'fg' => ItemMaster::TYPE_FG,
        'rm' => ItemMaster::TYPE_RM,
        'consumable' => ItemMaster::TYPE_CONSUMABLE,
        'machine' => ItemMaster::TYPE_MACHINE,
        'gauge_instrument' => ItemMaster::TYPE_GAUGE_INSTRUMENT,
        'packing_material' => ItemMaster::TYPE_PACKING_MATERIAL,
    ];

    private const LOOKUP_MODULES = [
        'finished-goods', 'raw-materials', 'consumables', 'machines', 'gauge-instruments', 'packing-materials',
    ];

    public function __construct(private ItemService $itemService)
    {
        $this->middleware($this->combinedLookupPermission(self::LOOKUP_MODULES))->only(['index']);
    }

    /**
     * Same OR-logic as ApiController::lookupPermission(), but across several
     * item-master modules at once -- this combined picker can be satisfied by
     * holding direct read access to any one of them, or by holding
     * read/write/modify on any module that lists one of them as a dependent
     * lookup (e.g. Sales Order users looking up Finished Goods/Raw Materials).
     */
    private function combinedLookupPermission(array $modules): string
    {
        $permissions = [];

        foreach ($modules as $module) {
            $permissions[] = "read {$module}";

            foreach (config("rbac_modules.lookup_access.{$module}", []) as $dependent) {
                foreach (['read', 'write', 'modify'] as $action) {
                    $permissions[] = "{$action} {$dependent}";
                }
            }
        }

        return 'permission:' . implode('|', array_unique($permissions));
    }

    /**
     * Combined item picker: one request across several item types instead of
     * one request per type (FG, RM, Consumables, ...).
     *
     * GET /v1/items?types=fg,rm,consumable&search=...
     */
    public function index(Request $request)
    {
        $types = array_filter(array_map('trim', explode(',', (string) $request->query('types', ''))));

        $itemTypes = array_values(array_unique(array_map(
            fn ($type) => self::TYPE_MAP[strtolower($type)] ?? null,
            $types
        )));
        $itemTypes = array_filter($itemTypes, fn ($type) => $type !== null);

        $items = $this->itemService->getItemsByTypes(
            $itemTypes,
            (int) $request->query('per_page', 15),
            $request->query('search')
        );

        return $this->paginated('Items retrieved', ItemResource::collection($items), $items);
    }
}

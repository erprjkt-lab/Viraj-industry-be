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

    public function __construct(private ItemService $itemService)
    {
        $this->middleware('permission:read finished-goods|read raw-materials|read consumables|read machines|read gauge-instruments|read packing-materials')->only(['index']);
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

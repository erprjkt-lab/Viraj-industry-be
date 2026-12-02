<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemTypeResource;
use App\Models\ItemType;
use App\Services\ItemTypeService;

class ItemTypeController extends ApiController
{
    public function __construct(private ItemTypeService $itemTypeService)
    {
        $this->middleware($this->lookupPermission('read item-types', 'item-types'))->only(['index', 'show']);
    }

    public function index()
    {
        $itemTypes = $this->itemTypeService->list();

        return $this->success('Item types retrieved', ItemTypeResource::collection($itemTypes));
    }

    public function show(ItemType $itemType)
    {
        $itemType = $this->itemTypeService->find($itemType->id);

        return $this->success('Item type retrieved', ItemTypeResource::make($itemType));
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemBomResource;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Services\ItemBomService;
use Illuminate\Http\Request;

class ItemBomController extends ApiController
{
    public function __construct(private ItemBomService $itemBomService)
    {
        $this->middleware('permission:read item-bom')->only(['index']);
        $this->middleware('permission:write item-bom')->only(['store']);
        $this->middleware('permission:modify item-bom')->only(['update']);
        $this->middleware('permission:delete item-bom')->only(['destroy']);
    }

    public function index(ItemMaster $item)
    {
        $bom = $this->itemBomService->getBomForItem($item->id);

        return $this->success('Item BOM retrieved', ItemBomResource::collection($bom));
    }

    public function store(Request $request, ItemMaster $item)
    {
        $data = $request->validate([
            'component_item_id' => ['required', 'integer', 'exists:item_master,id'],
            'quantity_per_unit' => ['required', 'numeric', 'gt:0'],
            'uom_id' => ['nullable', 'integer', 'exists:uoms,id'],
            'scrap_allowance_percent' => ['nullable', 'numeric', 'between:0,100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $bomLine = $this->itemBomService->addLine($item->id, $data);

        return $this->created('Item BOM line added', ItemBomResource::make($bomLine));
    }

    public function update(Request $request, ItemBom $itemBom)
    {
        $data = $request->validate([
            'component_item_id' => ['sometimes', 'integer', 'exists:item_master,id'],
            'quantity_per_unit' => ['sometimes', 'numeric', 'gt:0'],
            'uom_id' => ['sometimes', 'nullable', 'integer', 'exists:uoms,id'],
            'scrap_allowance_percent' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            'status' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ]);

        $bomLine = $this->itemBomService->updateLine($itemBom->id, $data);

        return $this->success('Item BOM line updated', ItemBomResource::make($bomLine));
    }

    public function destroy(ItemBom $itemBom)
    {
        $this->itemBomService->deleteLine($itemBom->id);

        return $this->success('Item BOM line deleted');
    }
}

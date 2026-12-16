<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemCostingResource;
use App\Models\ItemCosting;
use App\Services\ItemCostingService;
use Illuminate\Http\Request;

class ItemCostingController extends ApiController
{
    public function __construct(private ItemCostingService $itemCostingService)
    {
        $this->middleware($this->lookupPermission('read item-costings', 'item-costings'))->only(['index', 'show']);
        $this->middleware('permission:write item-costings')->only(['store']);
        $this->middleware('permission:modify item-costings')->only(['update']);
        $this->middleware('permission:delete item-costings')->only(['destroy', 'destroyItem']);
    }

    public function index(Request $request)
    {
        $costings = $this->itemCostingService->getCostings(
            (int) $request->query('per_page', 15),
            $request->query('search'),
            $request->query('item_id') !== null ? (int) $request->query('item_id') : null
        );

        return $this->paginated('Item costings retrieved', ItemCostingResource::collection($costings), $costings);
    }

    public function show(ItemCosting $itemCosting)
    {
        $itemCosting = $this->itemCostingService->getCostingById($itemCosting->id);

        return $this->success('Item costing retrieved', ItemCostingResource::make($itemCosting));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        $itemCosting = $this->itemCostingService->createCosting($data);

        return $this->created('Item costing created', ItemCostingResource::make($itemCosting));
    }

    public function update(Request $request, ItemCosting $itemCosting)
    {
        $data = $request->validate($this->rules(false));

        $itemCosting = $this->itemCostingService->updateCosting($itemCosting->id, $data);

        return $this->success('Item costing updated', ItemCostingResource::make($itemCosting));
    }

    public function destroy(ItemCosting $itemCosting)
    {
        $this->itemCostingService->deleteCosting($itemCosting->id);

        return $this->success('Item costing deleted');
    }

    public function destroyItem(ItemCosting $itemCosting, int $item)
    {
        $itemCosting = $this->itemCostingService->deleteCostingItem($itemCosting->id, $item);

        return $this->success('Costing row deleted', ItemCostingResource::make($itemCosting));
    }

    protected function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'item_id' => [$presence, 'integer', 'exists:item_master,id'],
            'batch' => [$presence, 'numeric', 'min:0.001'],
            'casting_price' => [$presence, 'numeric', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:item_costing_items,id'],
            'items.*.material_name' => ['required', 'string', 'max:150'],
            'items.*.formula_type' => ['nullable', 'string', 'in:standard,manual,scrap_burn,runner,casting_price'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.rate2' => ['nullable', 'numeric', 'min:0'],
            'items.*.batch' => ['nullable', 'numeric', 'min:0.001'],
            'items.*.use_material' => ['required', 'numeric', 'min:0'],
            'items.*.sequence_no' => ['nullable', 'integer'],
        ];
    }
}

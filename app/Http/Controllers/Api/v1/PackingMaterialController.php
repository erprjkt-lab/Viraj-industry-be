<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemResource;
use App\Models\ItemMaster;
use App\Services\ItemService;
use Illuminate\Http\Request;

class PackingMaterialController extends ApiController
{
    protected int $itemType = ItemMaster::TYPE_PACKING_MATERIAL;

    public function __construct(private ItemService $itemService)
    {
        $this->middleware($this->lookupPermission('read packing-materials', 'packing-materials'))->only(['index', 'show']);
        $this->middleware('permission:write packing-materials')->only(['store']);
        $this->middleware('permission:modify packing-materials')->only(['update']);
        $this->middleware('permission:delete packing-materials')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $items = $this->itemService->getItemsByType($this->itemType, (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Packing materials retrieved', ItemResource::collection($items), $items);
    }

    public function show($id)
    {
        $item = $this->itemService->getItemById($this->itemType, (int) $id);

        return $this->success('Packing material retrieved', ItemResource::make($item));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_code' => ['nullable', 'string', 'max:20', 'unique:item_master,item_code'],
            'item_name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer'],
            'uom_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric'],
            'reorder_level' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer'],
            'batch_tracking' => ['nullable', 'boolean'],
            'heat_tracking' => ['nullable', 'boolean'],
            'serial_tracking' => ['nullable', 'boolean'],
            'image' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $item = $this->itemService->createItem($data, $this->itemType);

        return $this->created('Packing material created', ItemResource::make($item));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'item_code' => ['sometimes', 'string', 'max:20', "unique:item_master,item_code,{$id}"],
            'item_name' => ['sometimes', 'string', 'max:150'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'uom_id' => ['sometimes', 'nullable', 'integer'],
            'price' => ['sometimes', 'nullable', 'numeric'],
            'reorder_level' => ['sometimes', 'nullable', 'numeric'],
            'status' => ['sometimes', 'nullable', 'integer'],
            'batch_tracking' => ['sometimes', 'boolean'],
            'heat_tracking' => ['sometimes', 'boolean'],
            'serial_tracking' => ['sometimes', 'boolean'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $item = $this->itemService->updateItem($this->itemType, (int) $id, $data);

        return $this->success('Packing material updated', ItemResource::make($item));
    }

    public function destroy($id)
    {
        $this->itemService->deleteItem($this->itemType, (int) $id);

        return $this->success('Packing material deleted');
    }
}

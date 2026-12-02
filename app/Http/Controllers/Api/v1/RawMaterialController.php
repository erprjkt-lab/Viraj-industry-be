<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemResource;
use App\Models\ItemMaster;
use App\Services\ItemService;
use Illuminate\Http\Request;

class RawMaterialController extends ApiController
{
    protected int $itemType = ItemMaster::TYPE_RM;

    public function __construct(private ItemService $itemService)
    {
        $this->middleware($this->lookupPermission('read raw-materials', 'raw-materials'))->only(['index', 'show']);
        $this->middleware('permission:write raw-materials')->only(['store']);
        $this->middleware('permission:modify raw-materials')->only(['update']);
        $this->middleware('permission:delete raw-materials')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $items = $this->itemService->getItemsByType($this->itemType, (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Raw materials retrieved', ItemResource::collection($items), $items);
    }

    public function show($id)
    {
        $item = $this->itemService->getItemById($this->itemType, (int) $id);

        return $this->success('Raw material retrieved', ItemResource::make($item));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_code' => ['nullable', 'string', 'max:20', 'unique:item_master,item_code'],
            'item_name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer'],
            'brand' => ['nullable', 'string', 'max:100'],
            'uom_id' => ['nullable', 'integer'],
            'alternate_uom_id' => ['nullable', 'integer'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'gst_percent' => ['nullable', 'numeric'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric'],
            'reorder_level' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer'],
            'batch_tracking' => ['nullable', 'boolean'],
            'heat_tracking' => ['nullable', 'boolean'],
            'serial_tracking' => ['nullable', 'boolean'],
            'material_grade' => ['nullable', 'integer'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'shape' => ['nullable', 'string', 'max:50'],
            'diameter' => ['nullable', 'numeric'],
            'width' => ['nullable', 'numeric'],
            'thickness' => ['nullable', 'numeric'],
            'length' => ['nullable', 'numeric'],
            'density' => ['nullable', 'numeric'],
            'color' => ['nullable', 'string', 'max:50'],
        ]);

        $item = $this->itemService->createItem($data, $this->itemType);

        return $this->created('Raw material created', ItemResource::make($item));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'item_code' => ['sometimes', 'string', 'max:20', "unique:item_master,item_code,{$id}"],
            'item_name' => ['sometimes', 'string', 'max:150'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'uom_id' => ['sometimes', 'nullable', 'integer'],
            'alternate_uom_id' => ['sometimes', 'nullable', 'integer'],
            'hsn_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'gst_percent' => ['sometimes', 'nullable', 'numeric'],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price' => ['sometimes', 'nullable', 'numeric'],
            'reorder_level' => ['sometimes', 'nullable', 'numeric'],
            'status' => ['sometimes', 'nullable', 'integer'],
            'batch_tracking' => ['sometimes', 'boolean'],
            'heat_tracking' => ['sometimes', 'boolean'],
            'serial_tracking' => ['sometimes', 'boolean'],
            'material_grade' => ['sometimes', 'nullable', 'integer'],
            'material_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shape' => ['sometimes', 'nullable', 'string', 'max:50'],
            'diameter' => ['sometimes', 'nullable', 'numeric'],
            'width' => ['sometimes', 'nullable', 'numeric'],
            'thickness' => ['sometimes', 'nullable', 'numeric'],
            'length' => ['sometimes', 'nullable', 'numeric'],
            'density' => ['sometimes', 'nullable', 'numeric'],
            'color' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        $item = $this->itemService->updateItem($this->itemType, (int) $id, $data);

        return $this->success('Raw material updated', ItemResource::make($item));
    }

    public function destroy($id)
    {
        $this->itemService->deleteItem($this->itemType, (int) $id);

        return $this->success('Raw material deleted');
    }
}

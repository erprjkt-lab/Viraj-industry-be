<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemResource;
use App\Models\ItemMaster;
use App\Services\ItemService;
use Illuminate\Http\Request;

class FinishedGoodController extends ApiController
{
    protected int $itemType = ItemMaster::TYPE_FG;

    public function __construct(private ItemService $itemService)
    {
        $this->middleware($this->lookupPermission('read finished-goods', 'finished-goods'))->only(['index', 'show']);
        $this->middleware('permission:write finished-goods')->only(['store']);
        $this->middleware('permission:modify finished-goods')->only(['update']);
        $this->middleware('permission:delete finished-goods')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $items = $this->itemService->getItemsByType($this->itemType, (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Finished goods retrieved', ItemResource::collection($items), $items);
    }

    public function show($id)
    {
        $item = $this->itemService->getItemById($this->itemType, (int) $id);

        return $this->success('Finished good retrieved', ItemResource::make($item));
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
            'party_id' => ['nullable', 'integer'],
            'customer_part_no' => ['nullable', 'string', 'max:100'],
            'drawing_no' => ['nullable', 'string', 'max:100'],
            'drawing_revision' => ['nullable', 'string', 'max:50'],
            'drawing_file' => ['nullable', 'string', 'max:255'],
            'material_grade' => ['nullable', 'integer'],
            'weight' => ['nullable', 'numeric'],
            'cavity' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $item = $this->itemService->createItem($data, $this->itemType);

        return $this->created('Finished good created', ItemResource::make($item));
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
            'party_id' => ['sometimes', 'nullable', 'integer'],
            'customer_part_no' => ['sometimes', 'nullable', 'string', 'max:100'],
            'drawing_no' => ['sometimes', 'nullable', 'string', 'max:100'],
            'drawing_revision' => ['sometimes', 'nullable', 'string', 'max:50'],
            'drawing_file' => ['sometimes', 'nullable', 'string', 'max:255'],
            'material_grade' => ['sometimes', 'nullable', 'integer'],
            'weight' => ['sometimes', 'nullable', 'numeric'],
            'cavity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $item = $this->itemService->updateItem($this->itemType, (int) $id, $data);

        return $this->success('Finished good updated', ItemResource::make($item));
    }

    public function destroy($id)
    {
        $this->itemService->deleteItem($this->itemType, (int) $id);

        return $this->success('Finished good deleted');
    }
}

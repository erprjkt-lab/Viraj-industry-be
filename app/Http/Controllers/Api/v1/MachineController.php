<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemResource;
use App\Models\ItemMaster;
use App\Services\ItemService;
use Illuminate\Http\Request;

class MachineController extends ApiController
{
    protected int $itemType = ItemMaster::TYPE_MACHINE;

    public function __construct(private ItemService $itemService)
    {
        $this->middleware($this->lookupPermission('read machines', 'machines'))->only(['index', 'show']);
        $this->middleware('permission:write machines')->only(['store']);
        $this->middleware('permission:modify machines')->only(['update']);
        $this->middleware('permission:delete machines')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $items = $this->itemService->getItemsByType($this->itemType, (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Machines retrieved', ItemResource::collection($items), $items);
    }

    public function show($id)
    {
        $item = $this->itemService->getItemById($this->itemType, (int) $id);

        return $this->success('Machine retrieved', ItemResource::make($item));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_code' => ['nullable', 'string', 'max:20', 'unique:item_master,item_code'],
            'item_name' => ['required', 'string', 'max:150'],
            'machine_make' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'string', 'max:100'],
            'power_rating' => ['nullable', 'string', 'max:100'],
            'installation_date' => ['nullable', 'date'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'amc_expiry' => ['nullable', 'date'],
            'maintenance_interval' => ['nullable', 'string', 'max:100'],
            'machine_location' => ['nullable', 'string', 'max:150'],
            'price' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer'],
            'batch_tracking' => ['nullable', 'boolean'],
            'heat_tracking' => ['nullable', 'boolean'],
            'serial_tracking' => ['nullable', 'boolean'],
            'image' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $item = $this->itemService->createItem($data, $this->itemType);

        return $this->created('Machine created', ItemResource::make($item));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'item_code' => ['sometimes', 'string', 'max:20', "unique:item_master,item_code,{$id}"],
            'item_name' => ['sometimes', 'string', 'max:150'],
            'machine_make' => ['sometimes', 'nullable', 'string', 'max:100'],
            'model' => ['sometimes', 'nullable', 'string', 'max:100'],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'capacity' => ['sometimes', 'nullable', 'string', 'max:100'],
            'power_rating' => ['sometimes', 'nullable', 'string', 'max:100'],
            'installation_date' => ['sometimes', 'nullable', 'date'],
            'purchase_date' => ['sometimes', 'nullable', 'date'],
            'warranty_expiry' => ['sometimes', 'nullable', 'date'],
            'amc_expiry' => ['sometimes', 'nullable', 'date'],
            'maintenance_interval' => ['sometimes', 'nullable', 'string', 'max:100'],
            'machine_location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'price' => ['sometimes', 'nullable', 'numeric'],
            'status' => ['sometimes', 'nullable', 'integer'],
            'batch_tracking' => ['sometimes', 'boolean'],
            'heat_tracking' => ['sometimes', 'boolean'],
            'serial_tracking' => ['sometimes', 'boolean'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $item = $this->itemService->updateItem($this->itemType, (int) $id, $data);

        return $this->success('Machine updated', ItemResource::make($item));
    }

    public function destroy($id)
    {
        $this->itemService->deleteItem($this->itemType, (int) $id);

        return $this->success('Machine deleted');
    }
}

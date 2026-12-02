<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemResource;
use App\Models\ItemMaster;
use App\Services\ItemService;
use Illuminate\Http\Request;

class GaugeInstrumentController extends ApiController
{
    protected int $itemType = ItemMaster::TYPE_GAUGE_INSTRUMENT;

    public function __construct(private ItemService $itemService)
    {
        $this->middleware($this->lookupPermission('read gauge-instruments', 'gauge-instruments'))->only(['index', 'show']);
        $this->middleware('permission:write gauge-instruments')->only(['store']);
        $this->middleware('permission:modify gauge-instruments')->only(['update']);
        $this->middleware('permission:delete gauge-instruments')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $items = $this->itemService->getItemsByType($this->itemType, (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Gauge & instruments retrieved', ItemResource::collection($items), $items);
    }

    public function show($id)
    {
        $item = $this->itemService->getItemById($this->itemType, (int) $id);

        return $this->success('Gauge & instrument retrieved', ItemResource::make($item));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_code' => ['nullable', 'string', 'max:20', 'unique:item_master,item_code'],
            'item_name' => ['required', 'string', 'max:150'],
            'uom_id' => ['nullable', 'integer', 'exists:uoms,id'],
            'gauge_type' => ['nullable', 'string', 'max:100'],
            'instrument_range' => ['nullable', 'string', 'max:100'],
            'accuracy' => ['nullable', 'string', 'max:100'],
            'least_count' => ['nullable', 'string', 'max:100'],
            'calibration_frequency' => ['nullable', 'string', 'max:100'],
            'calibration_due_date' => ['nullable', 'date'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer'],
            'batch_tracking' => ['nullable', 'boolean'],
            'heat_tracking' => ['nullable', 'boolean'],
            'serial_tracking' => ['nullable', 'boolean'],
            'image' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $item = $this->itemService->createItem($data, $this->itemType);

        return $this->created('Gauge & instrument created', ItemResource::make($item));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'item_code' => ['sometimes', 'string', 'max:20', "unique:item_master,item_code,{$id}"],
            'item_name' => ['sometimes', 'string', 'max:150'],
            'uom_id' => ['sometimes', 'nullable', 'integer', 'exists:uoms,id'],
            'gauge_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'instrument_range' => ['sometimes', 'nullable', 'string', 'max:100'],
            'accuracy' => ['sometimes', 'nullable', 'string', 'max:100'],
            'least_count' => ['sometimes', 'nullable', 'string', 'max:100'],
            'calibration_frequency' => ['sometimes', 'nullable', 'string', 'max:100'],
            'calibration_due_date' => ['sometimes', 'nullable', 'date'],
            'certificate_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'manufacturer' => ['sometimes', 'nullable', 'string', 'max:150'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'price' => ['sometimes', 'nullable', 'numeric'],
            'status' => ['sometimes', 'nullable', 'integer'],
            'batch_tracking' => ['sometimes', 'boolean'],
            'heat_tracking' => ['sometimes', 'boolean'],
            'serial_tracking' => ['sometimes', 'boolean'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $item = $this->itemService->updateItem($this->itemType, (int) $id, $data);

        return $this->success('Gauge & instrument updated', ItemResource::make($item));
    }

    public function destroy($id)
    {
        $this->itemService->deleteItem($this->itemType, (int) $id);

        return $this->success('Gauge & instrument deleted');
    }
}

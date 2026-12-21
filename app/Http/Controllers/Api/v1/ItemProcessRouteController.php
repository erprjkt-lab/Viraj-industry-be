<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemProcessRouteResource;
use App\Models\ItemMaster;
use App\Services\ItemProcessRouteService;
use Illuminate\Http\Request;

class ItemProcessRouteController extends ApiController
{
    public function __construct(private ItemProcessRouteService $itemProcessRouteService)
    {
        $this->middleware($this->lookupPermission('read item-process-routes', 'item-process-routes'))->only(['show']);
        $this->middleware('permission:write item-process-routes|write item-bom')->only(['store']);
        $this->middleware('permission:delete item-process-routes')->only(['destroy']);
    }

    public function show(ItemMaster $item)
    {
        $route = $this->itemProcessRouteService->getActiveRoute($item->id);

        return $this->success('Item process route retrieved', ItemProcessRouteResource::collection($route));
    }

    public function store(Request $request, ItemMaster $item)
    {
        $data = $request->validate([
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.process_id' => ['required', 'integer', 'exists:processes,id', 'distinct'],
            'steps.*.cycle_time_seconds' => ['nullable', 'integer', 'min:0'],
            'steps.*.cavity' => ['nullable', 'integer', 'min:1'],
            'steps.*.is_optional' => ['nullable', 'boolean'],
        ]);

        $route = $this->itemProcessRouteService->defineRoute($item->id, $data['steps']);

        return $this->created('Item process route created', ItemProcessRouteResource::collection($route));
    }

    public function destroy(ItemMaster $item)
    {
        $this->itemProcessRouteService->removeRoute($item->id);

        return $this->success('Item process route deactivated');
    }
}

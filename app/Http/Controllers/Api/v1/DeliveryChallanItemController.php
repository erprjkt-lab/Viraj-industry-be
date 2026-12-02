<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\DeliveryChallanItemListResource;
use App\Services\DeliveryChallanItemService;
use Illuminate\Http\Request;

class DeliveryChallanItemController extends ApiController
{
    public function __construct(private DeliveryChallanItemService $deliveryChallanItemService)
    {
        $this->middleware('permission:read delivery-challans')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'delivery_challan_id', 'party_id', 'status', 'from_date', 'to_date', 'search', 'pending_billing']);
        $items = $this->deliveryChallanItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Delivery challan items retrieved', DeliveryChallanItemListResource::collection($items), $items);
    }
}

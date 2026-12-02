<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseOrderItemListResource;
use App\Services\PurchaseOrderItemService;
use Illuminate\Http\Request;

class PurchaseOrderItemController extends ApiController
{
    public function __construct(private PurchaseOrderItemService $purchaseOrderItemService)
    {
        $this->middleware('permission:read purchase-orders')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'purchase_order_id', 'supplier_id', 'status', 'from_date', 'to_date', 'pending_only', 'search']);
        $items = $this->purchaseOrderItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase order items retrieved', PurchaseOrderItemListResource::collection($items), $items);
    }
}

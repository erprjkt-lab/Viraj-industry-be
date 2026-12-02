<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseRequisitionItemListResource;
use App\Services\PurchaseRequisitionItemService;
use Illuminate\Http\Request;

class PurchaseRequisitionItemController extends ApiController
{
    public function __construct(private PurchaseRequisitionItemService $purchaseRequisitionItemService)
    {
        $this->middleware('permission:read purchase-requisitions')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'purchase_requisition_id', 'department_id', 'status', 'from_date', 'to_date', 'pending_only', 'search']);
        $items = $this->purchaseRequisitionItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase requisition items retrieved', PurchaseRequisitionItemListResource::collection($items), $items);
    }
}

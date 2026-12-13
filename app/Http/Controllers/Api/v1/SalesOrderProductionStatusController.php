<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesOrderItemListResource;
use App\Services\SalesOrderItemService;
use Illuminate\Http\Request;

// Ordered vs put on job cards vs finished, per sales order line.
class SalesOrderProductionStatusController extends ApiController
{
    public function __construct(private SalesOrderItemService $salesOrderItemService)
    {
        $this->middleware('permission:read sales-order-production-status')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'sales_order_id', 'party_id', 'status', 'from_date', 'to_date', 'search']);
        $items = $this->salesOrderItemService->getProductionStatus($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales order production status retrieved', SalesOrderItemListResource::collection($items), $items);
    }
}

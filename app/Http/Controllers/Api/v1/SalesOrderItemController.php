<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesOrderItemListResource;
use App\Services\SalesOrderItemService;
use Illuminate\Http\Request;

class SalesOrderItemController extends ApiController
{
    public function __construct(private SalesOrderItemService $salesOrderItemService)
    {
        $this->middleware('permission:read sales-orders')->only(['index', 'productionStatus']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'sales_order_id', 'party_id', 'status', 'from_date', 'to_date', 'search']);
        $items = $this->salesOrderItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales order items retrieved', SalesOrderItemListResource::collection($items), $items);
    }

    // Ordered vs finished (from linked job cards) per sales order line.
    public function productionStatus(Request $request)
    {
        $filters = $request->only(['item_id', 'sales_order_id', 'party_id', 'status', 'from_date', 'to_date', 'search']);
        $items = $this->salesOrderItemService->getProductionStatus($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales order production status retrieved', SalesOrderItemListResource::collection($items), $items);
    }
}

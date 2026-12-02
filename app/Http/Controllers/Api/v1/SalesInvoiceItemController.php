<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesInvoiceItemListResource;
use App\Services\SalesInvoiceItemService;
use Illuminate\Http\Request;

class SalesInvoiceItemController extends ApiController
{
    public function __construct(private SalesInvoiceItemService $salesInvoiceItemService)
    {
        $this->middleware('permission:read sales-invoices')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'sales_invoice_id', 'party_id', 'status', 'from_date', 'to_date']);
        $items = $this->salesInvoiceItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales invoice items retrieved', SalesInvoiceItemListResource::collection($items), $items);
    }
}

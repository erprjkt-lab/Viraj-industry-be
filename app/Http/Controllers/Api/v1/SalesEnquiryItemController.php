<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SalesEnquiryItemListResource;
use App\Services\SalesEnquiryItemService;
use Illuminate\Http\Request;

class SalesEnquiryItemController extends ApiController
{
    public function __construct(private SalesEnquiryItemService $salesEnquiryItemService)
    {
        $this->middleware('permission:read sales-enquiries')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'sales_enquiry_id', 'party_id', 'status', 'feasible_status', 'from_date', 'to_date', 'search']);
        $items = $this->salesEnquiryItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Sales enquiry items retrieved', SalesEnquiryItemListResource::collection($items), $items);
    }
}

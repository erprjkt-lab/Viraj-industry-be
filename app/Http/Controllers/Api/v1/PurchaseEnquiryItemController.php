<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\PurchaseEnquiryItemListResource;
use App\Services\PurchaseEnquiryItemService;
use Illuminate\Http\Request;

class PurchaseEnquiryItemController extends ApiController
{
    public function __construct(private PurchaseEnquiryItemService $purchaseEnquiryItemService)
    {
        $this->middleware('permission:read purchase-enquiries')->only(['index', 'counts']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'purchase_enquiry_id', 'status', 'priority', 'from_date', 'to_date', 'search']);
        $items = $this->purchaseEnquiryItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Purchase enquiry items retrieved', PurchaseEnquiryItemListResource::collection($items), $items);
    }

    public function counts(Request $request)
    {
        $filters = $request->only(['item_id', 'purchase_enquiry_id', 'priority', 'from_date', 'to_date', 'search']);
        $counts = $this->purchaseEnquiryItemService->getCounts($filters);

        return $this->success('Purchase enquiry item counts retrieved', $counts);
    }
}

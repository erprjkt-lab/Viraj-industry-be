<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\GrnItemListResource;
use App\Services\GrnItemService;
use Illuminate\Http\Request;

class GrnItemController extends ApiController
{
    public function __construct(private GrnItemService $grnItemService)
    {
        $this->middleware('permission:read grn')->only(['index']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'grn_id', 'supplier_id', 'line_status', 'from_date', 'to_date', 'item_type', 'search', 'pending_billing']);
        $items = $this->grnItemService->getItems($filters, (int) $request->query('per_page', 15));

        return $this->paginated('GRN items retrieved', GrnItemListResource::collection($items), $items);
    }
}

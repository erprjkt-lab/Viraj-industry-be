<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CustomerItemPriceResource;
use App\Models\CustomerItemPrice;
use App\Services\CustomerItemPriceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerItemPriceController extends ApiController
{
    public function __construct(private CustomerItemPriceService $priceService)
    {
        $this->middleware('permission:read customer-item-prices')->only(['index', 'show']);
        $this->middleware('permission:write customer-item-prices')->only(['store']);
        $this->middleware('permission:modify customer-item-prices')->only(['update']);
        $this->middleware('permission:delete customer-item-prices')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'party_id', 'from_date', 'to_date']);
        $prices = $this->priceService->getPrices($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Customer prices retrieved', CustomerItemPriceResource::collection($prices), $prices);
    }

    public function show(CustomerItemPrice $customerItemPrice)
    {
        $price = $this->priceService->getPriceById($customerItemPrice->id);

        return $this->success('Customer price retrieved', CustomerItemPriceResource::make($price));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('party_master', 'id')->where('role', 'customer')->whereNull('deleted_at')],
            'item_id' => ['required', 'integer', Rule::exists('item_master', 'id')->whereNull('deleted_at')],
            'rate' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->created('Customer price added', CustomerItemPriceResource::make($this->priceService->createPrice($data)));
    }

    // Customer and item are fixed once added: a different pair is a different history.
    public function update(Request $request, CustomerItemPrice $customerItemPrice)
    {
        $data = $request->validate([
            'rate' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'effective_from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'remark' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $price = $this->priceService->updatePrice($customerItemPrice->id, $data);

        return $this->success('Customer price updated', CustomerItemPriceResource::make($price));
    }

    public function destroy(CustomerItemPrice $customerItemPrice)
    {
        $this->priceService->deletePrice($customerItemPrice->id);

        return $this->success('Customer price deleted');
    }
}

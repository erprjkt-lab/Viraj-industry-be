<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\OpeningStockResource;
use App\Models\OpeningStock;
use App\Services\OpeningStockService;
use Illuminate\Http\Request;

class OpeningStockController extends ApiController
{
    public function __construct(private OpeningStockService $openingStockService)
    {
        $this->middleware('permission:read opening-stock')->only(['index', 'show']);
        $this->middleware('permission:write opening-stock')->only('store');
        $this->middleware('permission:delete opening-stock')->only('destroy');
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'location_id', 'from_date', 'to_date']);
        $openingStocks = $this->openingStockService->getAll($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Opening stock entries retrieved', OpeningStockResource::collection($openingStocks), $openingStocks);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $openingStock = $this->openingStockService->create($data);

        return $this->created('Opening stock posted', OpeningStockResource::make($openingStock));
    }

    public function show(OpeningStock $openingStock)
    {
        $openingStock = $this->openingStockService->getById($openingStock->id);

        return $this->success('Opening stock entry retrieved', OpeningStockResource::make($openingStock));
    }

    public function destroy(OpeningStock $openingStock)
    {
        $this->openingStockService->delete($openingStock->id);

        return $this->success('Opening stock entry deleted and stock reversed');
    }

    protected function rules(): array
    {
        return [
            'entry_number' => ['nullable', 'string', 'max:30', 'unique:opening_stocks,entry_number'],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.location_id' => ['required', 'integer', 'exists:location_master,id'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.heat_no' => ['nullable', 'string', 'max:100'],
            'items.*.serial_no' => ['nullable', 'string', 'max:100'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999999.999'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

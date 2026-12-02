<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\StockTransferResource;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use Illuminate\Http\Request;

class StockTransferController extends ApiController
{
    public function __construct(private StockTransferService $stockTransferService)
    {
        $this->middleware('permission:read stock-transfer')->only(['index', 'show']);
        $this->middleware('permission:write stock-transfer')->only('store');
        $this->middleware('permission:delete stock-transfer')->only('destroy');
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'from_location_id', 'to_location_id', 'from_date', 'to_date']);
        $stockTransfers = $this->stockTransferService->getAll($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Stock transfers retrieved', StockTransferResource::collection($stockTransfers), $stockTransfers);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $stockTransfer = $this->stockTransferService->create($data);

        return $this->created('Stock transfer posted', StockTransferResource::make($stockTransfer));
    }

    public function show(StockTransfer $stockTransfer)
    {
        $stockTransfer = $this->stockTransferService->getById($stockTransfer->id);

        return $this->success('Stock transfer entry retrieved', StockTransferResource::make($stockTransfer));
    }

    public function destroy(StockTransfer $stockTransfer)
    {
        $this->stockTransferService->delete($stockTransfer->id);

        return $this->success('Stock transfer entry deleted and stock reversed');
    }

    protected function rules(): array
    {
        return [
            'transfer_number' => ['nullable', 'string', 'max:30', 'unique:stock_transfers,transfer_number'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'from_location_id' => ['required', 'integer', 'exists:location_master,id', 'different:to_location_id'],
            'to_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.heat_no' => ['nullable', 'string', 'max:100'],
            'items.*.serial_no' => ['nullable', 'string', 'max:100'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999999.999'],
            'items.*.remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

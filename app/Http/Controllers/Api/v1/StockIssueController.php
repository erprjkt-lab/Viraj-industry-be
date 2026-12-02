<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\StockIssueResource;
use App\Models\StockRequisition;
use App\Services\StockIssueService;
use Illuminate\Http\Request;

class StockIssueController extends ApiController
{
    public function __construct(private StockIssueService $stockIssueService)
    {
        $this->middleware('permission:read stock-issues')->only(['index', 'all']);
        $this->middleware('permission:write stock-issues')->only(['store', 'storeDirect']);
    }

    public function index(StockRequisition $stockRequisition)
    {
        $issues = $this->stockIssueService->getIssues($stockRequisition->id);

        return $this->success('Stock issues retrieved', StockIssueResource::collection($issues));
    }

    public function store(Request $request, StockRequisition $stockRequisition)
    {
        $data = $request->validate([
            'issue_date' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock_requisition_item_id' => ['required', 'integer', 'exists:stock_requisition_items,id'],
            'lines.*.store_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:50'],
            'lines.*.heat_no' => ['nullable', 'string', 'max:50'],
            'lines.*.issued_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $issues = $this->stockIssueService->issue($stockRequisition->id, $data);

        return $this->created('Stock issued', StockIssueResource::collection($issues));
    }

    public function all(Request $request)
    {
        $filters = $request->only(['item_id', 'location_id', 'issued_to', 'from_date', 'to_date']);
        $issues = $this->stockIssueService->getAllIssues($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Stock issues retrieved', StockIssueResource::collection($issues), $issues);
    }

    public function storeDirect(Request $request)
    {
        $data = $request->validate([
            'issued_to' => ['required', 'integer', 'exists:employees,id'],
            'issue_date' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'lines.*.store_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:50'],
            'lines.*.heat_no' => ['nullable', 'string', 'max:50'],
            'lines.*.issued_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $issues = $this->stockIssueService->issueDirect($data);

        return $this->created('Stock issued directly', StockIssueResource::collection($issues));
    }
}

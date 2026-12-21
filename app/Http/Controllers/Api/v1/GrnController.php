<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\GrnItemResource;
use App\Http\Resources\GrnResource;
use App\Models\Grn;
use App\Models\GrnItem;
use App\Services\GrnService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class GrnController extends ApiController
{
    public function __construct(private GrnService $grnService)
    {
        $this->middleware('permission:read grn')->only(['index', 'show', 'pdf']);
        $this->middleware('permission:write grn')->only(['store']);
        $this->middleware('permission:modify grn')->only(['update', 'saveQc', 'updateItemRate', 'cancel']);
        $this->middleware('permission:delete grn')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'supplier_id', 'from_date', 'to_date', 'search']);
        $grns = $this->grnService->getGrns($filters, (int) $request->query('per_page', 15));

        return $this->paginated('GRNs retrieved', GrnResource::collection($grns), $grns);
    }

    public function show(Grn $grn)
    {
        $grn = $this->grnService->getGrnById($grn->id);

        return $this->success('GRN retrieved', GrnResource::make($grn));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:party_master,id'],
            'supplier_doc_no' => ['nullable', 'string', 'max:100'],
            'supplier_doc_date' => ['nullable', 'date'],
            'grn_date' => ['required', 'date'],
            'remark' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_item_id' => ['nullable', 'integer', 'exists:purchase_order_items,id'],
            'items.*.item_id' => ['required', 'integer', 'exists:item_master,id'],
            'items.*.grade_id' => ['nullable', 'integer', 'exists:material_grades,id'],
            'items.*.received_qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.commercial_unit' => ['nullable', 'string', 'max:50'],
            'items.*.commercial_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.heat_no' => ['nullable', 'string', 'max:100'],
            'items.*.serial_numbers' => ['nullable', 'array'],
            'items.*.serial_numbers.*' => ['string', 'max:100'],
            'items.*.location_id' => ['required', 'integer', 'exists:location_master,id'],
            'items.*.remark' => ['nullable', 'string'],
        ]);

        $grn = $this->grnService->createGrn($data);

        return $this->created('GRN created', GrnResource::make($grn));
    }

    public function update(Request $request, Grn $grn)
    {
        $this->assertNotStale($grn, $request->input('updated_at'));

        $data = $request->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:party_master,id'],
            'supplier_doc_no' => ['nullable', 'string', 'max:100'],
            'supplier_doc_date' => ['nullable', 'date'],
            'grn_date' => ['nullable', 'date'],
            'remark' => ['nullable', 'string'],
        ]);

        $grn = $this->grnService->updateGrn($grn->id, $data);

        return $this->success('GRN updated', GrnResource::make($grn));
    }

    public function destroy(Grn $grn)
    {
        $this->grnService->deleteGrn($grn->id);

        return $this->success('GRN deleted');
    }

    public function saveQc(Request $request, GrnItem $grnItem)
    {
        $data = $request->validate([
            'accepted_qty' => ['nullable', 'numeric', 'min:0'],
            'rejected_qty' => ['nullable', 'numeric', 'min:0'],
            'short_qty' => ['nullable', 'numeric', 'min:0'],
            'heat_verified' => ['nullable', 'boolean'],
            'test_report_id' => ['nullable', 'integer', 'exists:grn_test_report_v2,id'],
            'remark' => ['nullable', 'string'],
        ]);

        $item = $this->grnService->saveQcResult($grnItem->id, $data);

        return $this->success('QC result saved', GrnItemResource::make($item));
    }

    public function updateItemRate(Request $request, GrnItem $grnItem)
    {
        $data = $request->validate([
            'rate' => ['required', 'numeric', 'min:0'],
        ]);

        $item = $this->grnService->updateItemRate($grnItem->id, (float) $data['rate']);

        return $this->success('GRN item rate updated', GrnItemResource::make($item));
    }

    public function cancel(Grn $grn)
    {
        $grn = $this->grnService->cancelGrn($grn->id);

        return $this->success('GRN cancelled', GrnResource::make($grn));
    }

    public function pdf(Grn $grn)
    {
        $grn = $this->grnService->getGrnById($grn->id);

        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.grn', ['grn' => $grn, 'fillerHeight' => $fillerHeight]))
            ->download("{$grn->grn_no}.pdf");
    }
}

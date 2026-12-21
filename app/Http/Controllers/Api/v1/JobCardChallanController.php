<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardChallanResource;
use App\Models\JobCard;
use App\Models\JobCardChallan;
use App\Services\JobCardChallanService;
use App\Support\FullPagePdf;
use Illuminate\Http\Request;

class JobCardChallanController extends ApiController
{
    public function __construct(private JobCardChallanService $jobCardChallanService)
    {
        $this->middleware('permission:read job-card-challans')->only(['index', 'allChallans', 'counts', 'pdf']);
        $this->middleware('permission:write job-card-challans')->only(['store']);
        $this->middleware('permission:modify job-card-challans')->only(['markReceived', 'unmarkReceived', 'close']);
        $this->middleware('permission:delete job-card-challans')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $challans = $this->jobCardChallanService->getChallansForJobCard($jobCard->id);

        return $this->success('Job card challans retrieved', JobCardChallanResource::collection($challans));
    }

    public function allChallans(Request $request)
    {
        $filters = $request->only(['status', 'destination_party_id', 'from_date', 'to_date', 'search']);
        $challans = $this->jobCardChallanService->getChallans($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Outsource challans retrieved', JobCardChallanResource::collection($challans), $challans);
    }

    public function counts(Request $request)
    {
        $filters = $request->only(['destination_party_id', 'from_date', 'to_date']);
        $counts = $this->jobCardChallanService->getChallanCounts($filters);

        return $this->success('Outsource challan counts retrieved', $counts);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'challan_date' => ['nullable', 'date'],
            'destination_party_id' => ['required', 'integer', 'exists:party_master,id'],
            'vehicle_no' => ['nullable', 'string', 'max:20'],
            'transport_mode' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.challan_request_id' => ['required', 'integer', 'exists:job_card_challan_requests,id'],
            'items.*.dispatched_qty' => ['required', 'numeric', 'gt:0'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $challan = $this->jobCardChallanService->create($data);

        return $this->created('Job card challan created', JobCardChallanResource::make($challan));
    }

    public function destroy(JobCardChallan $challan)
    {
        $this->jobCardChallanService->deleteChallan($challan->id);

        return $this->success('Job card challan deleted');
    }

    public function markReceived(JobCardChallan $challan)
    {
        $challan = $this->jobCardChallanService->markReceived($challan->id);

        return $this->success('Job card challan marked received', JobCardChallanResource::make($challan));
    }

    public function unmarkReceived(JobCardChallan $challan)
    {
        $challan = $this->jobCardChallanService->unmarkReceived($challan->id);

        return $this->success('Job card challan reverted to open', JobCardChallanResource::make($challan));
    }

    public function close(JobCardChallan $challan)
    {
        $challan = $this->jobCardChallanService->close($challan->id);

        return $this->success('Job card challan closed', JobCardChallanResource::make($challan));
    }

    public function pdf(JobCardChallan $challan)
    {
        $challan = $this->jobCardChallanService->getChallanForPrint($challan->id);

        // Printed on pre-sized paper like the manual challan book: the items
        // box stretches so the signature block sits at the bottom of the page.
        return FullPagePdf::make(fn (int $fillerHeight) => app('dompdf.wrapper')
            ->loadView('pdf.outsource-challan', ['challan' => $challan, 'fillerHeight' => $fillerHeight]))
            ->download("{$challan->challan_number}.pdf");
    }
}

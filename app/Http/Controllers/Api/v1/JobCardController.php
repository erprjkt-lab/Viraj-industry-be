<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\JobCardResource;
use App\Models\JobCard;
use App\Services\JobCardRoutePrintService;
use App\Services\JobCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobCardController extends ApiController
{
    private const STATUS_LABELS = [
        JobCard::STATUS_DRAFT => 'Draft',
        JobCard::STATUS_IN_PROGRESS => 'In Progress',
        JobCard::STATUS_ON_HOLD => 'On Hold',
        JobCard::STATUS_COMPLETED => 'Completed',
        JobCard::STATUS_CLOSED => 'Closed',
    ];

    private const ROUTE_LABELS = [
        JobCard::ROUTE_STANDARD => 'Standard',
        JobCard::ROUTE_REWORK => 'Rework',
        JobCard::ROUTE_SAMPLE => 'Sample',
    ];

    public function __construct(
        private JobCardService $jobCardService,
        private JobCardRoutePrintService $jobCardRoutePrintService
    ) {
        $this->middleware('permission:read job-cards')->only(['index', 'show', 'routePdf', 'exportExcel', 'exportPdf']);
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:modify job-cards')->only(['update']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'item_id', 'party_id', 'from_date', 'to_date', 'search']);
        $jobCards = $this->jobCardService->getJobCards($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Job cards retrieved', JobCardResource::collection($jobCards), $jobCards);
    }

    public function show(JobCard $jobCard)
    {
        $jobCard = $this->jobCardService->getJobCardById($jobCard->id);

        return $this->success('Job card retrieved', JobCardResource::make($jobCard));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'job_card_date' => ['required', 'date'],
            'target_date' => ['required', 'date', 'after_or_equal:job_card_date'],
            'party_id' => ['nullable', 'integer', 'exists:party_master,id'],
            'item_id' => ['required', 'integer', 'exists:item_master,id'],
            'item_revision' => ['nullable', 'string', 'max:20'],
            'sales_order_line_id' => ['nullable', 'integer'],
            'ordered_qty' => ['required', 'numeric', 'gt:0'],
            'manufacturing_route' => ['nullable', 'integer', 'in:1,2,3'],
            'output_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'remark' => ['nullable', 'string'],
            'route' => ['nullable', 'array', 'min:1'],
            'route.*.process_id' => ['required_with:route', 'integer', 'exists:processes,id'],
        ]);

        $jobCard = $this->jobCardService->createJobCard($data);

        return $this->created('Job card created', JobCardResource::make($jobCard));
    }

    public function update(Request $request, JobCard $jobCard)
    {
        $this->assertNotStale($jobCard, $request->input('updated_at'));

        $data = $request->validate([
            'target_date' => ['sometimes', 'date'],
            'party_id' => ['sometimes', 'nullable', 'integer', 'exists:party_master,id'],
            'item_revision' => ['sometimes', 'nullable', 'string', 'max:20'],
            'sales_order_line_id' => ['sometimes', 'nullable', 'integer'],
            'ordered_qty' => ['sometimes', 'numeric', 'gt:0'],
            'manufacturing_route' => ['sometimes', 'integer', 'in:1,2,3'],
            'output_location_id' => ['sometimes', 'integer', 'exists:location_master,id'],
            'remark' => ['sometimes', 'nullable', 'string'],
        ]);

        $jobCard = $this->jobCardService->updateJobCard($jobCard->id, $data);

        return $this->success('Job card updated', JobCardResource::make($jobCard));
    }

    public function routePdf(JobCard $jobCard)
    {
        return $this->jobCardRoutePrintService->render($jobCard->id)
            ->stream("{$jobCard->job_card_number}-route.pdf");
    }

    public function destroy(JobCard $jobCard)
    {
        $this->jobCardService->deleteJobCard($jobCard->id);

        return $this->success('Job card deleted');
    }

    /**
     * Streamed CSV export of the job card list — same filters as index(),
     * walked via an unbuffered cursor so a large filtered set doesn't have
     * to be held in memory at once.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $request->only(['status', 'item_id', 'party_id', 'from_date', 'to_date', 'search']);

        $headers = [
            'job_card_number', 'job_card_date', 'target_date', 'item_name', 'party_name',
            'ordered_qty', 'output_location', 'status', 'manufacturing_route',
        ];

        return response()->streamDownload(function () use ($filters, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($this->jobCardService->cursorJobCards($filters) as $jobCard) {
                fputcsv($handle, [
                    $jobCard->job_card_number,
                    $jobCard->job_card_date?->toDateString(),
                    $jobCard->target_date?->toDateString(),
                    $jobCard->item?->item_name,
                    $jobCard->party?->party_name,
                    (float) $jobCard->ordered_qty,
                    $jobCard->outputLocation?->name,
                    self::STATUS_LABELS[$jobCard->status] ?? $jobCard->status,
                    self::ROUTE_LABELS[$jobCard->manufacturing_route] ?? $jobCard->manufacturing_route,
                ]);
            }

            fclose($handle);
        }, 'job-cards.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * PDF export of the job card list, same filters as index().
     */
    public function exportPdf(Request $request)
    {
        $filters = $request->only(['status', 'item_id', 'party_id', 'from_date', 'to_date', 'search']);

        $jobCards = $this->jobCardService->cursorJobCards($filters);

        return Pdf::loadView('pdf.job-card-list', [
            'jobCards' => $jobCards,
            'statusLabels' => self::STATUS_LABELS,
            'routeLabels' => self::ROUTE_LABELS,
        ])->download('job-cards.pdf');
    }
}

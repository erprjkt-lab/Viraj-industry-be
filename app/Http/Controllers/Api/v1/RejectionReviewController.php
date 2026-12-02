<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\RejectionReviewResource;
use App\Models\Rejection;
use App\Models\RejectionReview;
use App\Services\RejectionReviewService;
use Illuminate\Http\Request;

class RejectionReviewController extends ApiController
{
    public function __construct(private RejectionReviewService $rejectionReviewService)
    {
        $this->middleware('permission:read rejections')->only(['index']);
        $this->middleware('permission:write rejections')->only(['store']);
        $this->middleware('permission:approve rejections')->only(['approve']);
    }

    public function index(Rejection $rejection)
    {
        $reviews = $this->rejectionReviewService->getReviewsForRejection($rejection->id);

        return $this->success('Rejection reviews retrieved', RejectionReviewResource::collection($reviews));
    }

    public function store(Request $request, Rejection $rejection)
    {
        $data = $request->validate([
            'reviewed_qty' => ['required', 'numeric', 'gt:0'],
            'decision' => ['required', 'integer', 'in:1,2'],
            'reason_id' => ['required', 'integer', 'exists:rejection_reasons,id'],
            'origin_type' => ['nullable', 'integer', 'in:1,2'],
            'machine_id' => ['nullable', 'integer', 'exists:item_master,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:party_master,id'],
            'challan_item_id' => ['nullable', 'integer', 'exists:job_card_challan_items,id'],
            'rework_process_id' => ['nullable', 'integer', 'exists:processes,id'],
            'remark' => ['nullable', 'string'],
        ]);

        $review = $this->rejectionReviewService->createReview($rejection->id, $data);

        return $this->created('Rejection review recorded', RejectionReviewResource::make($review));
    }

    public function approve(RejectionReview $rejectionReview)
    {
        $review = $this->rejectionReviewService->approve($rejectionReview->id);

        return $this->success('Rejection review approved', RejectionReviewResource::make($review));
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\RejectionResource;
use App\Models\JobCard;
use App\Services\RejectionService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class RejectionController extends ApiController
{
    public function __construct(private RejectionService $rejectionService)
    {
        $this->middleware('permission:read rejections')->only(['index', 'pending', 'pendingByJobCard']);
    }

    public function index(JobCard $jobCard)
    {
        $rejections = $this->rejectionService->getRejectionsForJobCard($jobCard->id);

        return $this->success('Rejections retrieved', RejectionResource::collection($rejections));
    }

    public function pending(Request $request)
    {
        $filters = $request->only(['search']);
        $rejections = $this->rejectionService->getPendingRejections($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Pending rejections retrieved', RejectionResource::collection($rejections), $rejections);
    }

    public function pendingByJobCard(Request $request)
    {
        $filters = $request->only(['search']);
        $perPage = (int) $request->query('per_page', 15);
        $page = (int) $request->query('page', 1);

        $result = $this->rejectionService->getPendingGroupedByJobCard($filters, $perPage, $page);

        $paginator = new LengthAwarePaginator($result['items'], $result['total'], $perPage, $page);

        return $this->paginatedArray('Pending rejections grouped by job card retrieved', $paginator);
    }
}

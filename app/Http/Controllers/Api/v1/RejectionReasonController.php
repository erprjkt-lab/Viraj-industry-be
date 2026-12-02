<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\RejectionReasonResource;
use App\Models\RejectionReason;
use App\Services\RejectionReasonService;
use Illuminate\Http\Request;

class RejectionReasonController extends ApiController
{
    public function __construct(private RejectionReasonService $rejectionReasonService)
    {
        $this->middleware($this->lookupPermission('read rejection-reasons', 'rejection-reasons'))->only(['index', 'show']);
        $this->middleware('permission:write rejection-reasons')->only(['store']);
        $this->middleware('permission:modify rejection-reasons')->only(['update']);
        $this->middleware('permission:delete rejection-reasons')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['type', 'status', 'search']);
        $reasons = $this->rejectionReasonService->getReasons($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Rejection reasons retrieved', RejectionReasonResource::collection($reasons), $reasons);
    }

    public function show(RejectionReason $rejectionReason)
    {
        $reason = $this->rejectionReasonService->getReasonById($rejectionReason->id);

        return $this->success('Rejection reason retrieved', RejectionReasonResource::make($reason));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'integer', 'in:1,2'],
            'reason' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $reason = $this->rejectionReasonService->createReason($data);

        return $this->created('Rejection reason created', RejectionReasonResource::make($reason));
    }

    public function update(Request $request, RejectionReason $rejectionReason)
    {
        $data = $request->validate([
            'type' => ['sometimes', 'integer', 'in:1,2'],
            'reason' => ['sometimes', 'string', 'max:150'],
            'code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'status' => ['sometimes', 'nullable', 'integer', 'in:0,1'],
        ]);

        $reason = $this->rejectionReasonService->updateReason($rejectionReason->id, $data);

        return $this->success('Rejection reason updated', RejectionReasonResource::make($reason));
    }

    public function destroy(RejectionReason $rejectionReason)
    {
        $this->rejectionReasonService->deleteReason($rejectionReason->id);

        return $this->success('Rejection reason deleted');
    }
}

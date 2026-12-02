<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\TermsConditionResource;
use App\Models\TermsCondition;
use App\Services\TermsConditionService;
use Illuminate\Http\Request;

class TermsConditionController extends ApiController
{
    public function __construct(private TermsConditionService $termsConditionService)
    {
        $this->middleware($this->lookupPermission('read terms-conditions', 'terms-conditions'))->only(['index', 'show']);
        $this->middleware('permission:write terms-conditions')->only(['store']);
        $this->middleware('permission:modify terms-conditions')->only(['update']);
        $this->middleware('permission:delete terms-conditions')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['is_active', 'applicable_to']);
        $terms = $this->termsConditionService->getAll($filters, (int) $request->query('per_page', 15));

        return $this->paginated('Terms & conditions retrieved', TermsConditionResource::collection($terms), $terms);
    }

    public function show(TermsCondition $termsCondition)
    {
        return $this->success('Terms & condition retrieved', TermsConditionResource::make($termsCondition));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'applicable_to' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $term = $this->termsConditionService->create($data);

        return $this->created('Terms & condition created', TermsConditionResource::make($term));
    }

    public function update(Request $request, TermsCondition $termsCondition)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string'],
            'applicable_to' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $term = $this->termsConditionService->update($termsCondition->id, $data);

        return $this->success('Terms & condition updated', TermsConditionResource::make($term));
    }

    public function destroy(TermsCondition $termsCondition)
    {
        $this->termsConditionService->delete($termsCondition->id);

        return $this->success('Terms & condition deleted');
    }
}

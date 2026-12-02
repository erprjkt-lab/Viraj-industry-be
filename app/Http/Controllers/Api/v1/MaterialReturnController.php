<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MaterialReturnResource;
use App\Models\JobCard;
use App\Models\MaterialReturn;
use App\Services\MaterialReturnService;
use Illuminate\Http\Request;

class MaterialReturnController extends ApiController
{
    public function __construct(private MaterialReturnService $materialReturnService)
    {
        $this->middleware('permission:read job-cards')->only(['index']);
        $this->middleware('permission:write job-cards')->only(['store']);
        $this->middleware('permission:delete job-cards')->only(['destroy']);
    }

    public function index(JobCard $jobCard)
    {
        $returns = $this->materialReturnService->getReturnsForJobCard($jobCard->id);

        return $this->success('Material returns retrieved', MaterialReturnResource::collection($returns));
    }

    public function store(Request $request, JobCard $jobCard)
    {
        $data = $request->validate([
            'component_item_id' => ['required', 'integer', 'exists:item_master,id'],
            'store_location_id' => ['required', 'integer', 'exists:location_master,id'],
            'batch_no' => ['nullable', 'string', 'max:50'],
            'heat_no' => ['nullable', 'string', 'max:50'],
            'returned_qty' => ['required', 'numeric', 'gt:0'],
            'return_date' => ['nullable', 'date'],
        ]);

        $return = $this->materialReturnService->returnMaterial($jobCard->id, $data);

        return $this->created('Material returned', MaterialReturnResource::make($return));
    }

    public function destroy(MaterialReturn $materialReturn)
    {
        $this->materialReturnService->deleteReturn($materialReturn->id);

        return $this->success('Material return deleted');
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\UomResource;
use App\Models\Uom;
use App\Services\UomService;
use Illuminate\Http\Request;

class UomController extends ApiController
{
    public function __construct(private UomService $uomService)
    {
        $this->middleware($this->lookupPermission('read uom', 'uom'))->only(['index', 'show']);
    }

    public function index(Request $request)
    {
        $uoms = $this->uomService->list($request->query('search'));

        return $this->success('UOMs retrieved', UomResource::collection($uoms));
    }

    public function show(Uom $uom)
    {
        $uom = $this->uomService->find($uom->id);

        return $this->success('UOM retrieved', UomResource::make($uom));
    }
}

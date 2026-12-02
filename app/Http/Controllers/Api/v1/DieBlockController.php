<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\DieBlockResource;
use App\Models\DieBlock;
use App\Services\DieBlockService;
use Illuminate\Http\Request;

class DieBlockController extends ApiController
{
    public function __construct(private DieBlockService $dieBlockService)
    {
        $this->middleware($this->lookupPermission('read dies-blocks', 'dies-blocks'))->only(['index', 'show']);
        $this->middleware('permission:write dies-blocks')->only(['store']);
        $this->middleware('permission:modify dies-blocks')->only(['update']);
        $this->middleware('permission:delete dies-blocks')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $dieBlocks = $this->dieBlockService->getDieBlocks((int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Dies/Blocks retrieved', DieBlockResource::collection($dieBlocks), $dieBlocks);
    }

    public function show(DieBlock $dieBlock)
    {
        $dieBlock = $this->dieBlockService->getDieBlockById($dieBlock->id);

        return $this->success('Die/Block retrieved', DieBlockResource::make($dieBlock));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:100', 'unique:dies_blocks,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer'],
        ]);

        $dieBlock = $this->dieBlockService->createDieBlock($data);

        return $this->created('Die/Block created', DieBlockResource::make($dieBlock));
    }

    public function update(Request $request, DieBlock $dieBlock)
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:100', "unique:dies_blocks,code,{$dieBlock->id}"],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $dieBlock = $this->dieBlockService->updateDieBlock($dieBlock->id, $data);

        return $this->success('Die/Block updated', DieBlockResource::make($dieBlock));
    }

    public function destroy(DieBlock $dieBlock)
    {
        $this->dieBlockService->deleteDieBlock($dieBlock->id);

        return $this->success('Die/Block deleted');
    }
}

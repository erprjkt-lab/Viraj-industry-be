<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\HsnCodeResource;
use App\Models\HsnCode;
use App\Services\HsnCodeService;
use Illuminate\Http\Request;

class HsnCodeController extends ApiController
{
    public function __construct(private HsnCodeService $hsnCodeService)
    {
        $this->middleware($this->lookupPermission('read hsn-codes', 'hsn-codes'))->only(['index', 'show']);
        $this->middleware('permission:write hsn-codes')->only(['store']);
        $this->middleware('permission:modify hsn-codes')->only(['update']);
        $this->middleware('permission:delete hsn-codes')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $hsnCodes = $this->hsnCodeService->getHsnCodes((int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('HSN codes retrieved', HsnCodeResource::collection($hsnCodes), $hsnCodes);
    }

    public function show(HsnCode $hsnCode)
    {
        $hsnCode = $this->hsnCodeService->getHsnCodeById($hsnCode->id);

        return $this->success('HSN code retrieved', HsnCodeResource::make($hsnCode));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'hsn' => ['required', 'string', 'max:20', 'unique:hsn_codes,hsn'],
            'description' => ['nullable', 'string', 'max:255'],
            'gst_rate' => ['nullable', 'numeric'],
            'cgst_rate' => ['nullable', 'numeric'],
            'sgst_rate' => ['nullable', 'numeric'],
            'igst_rate' => ['nullable', 'numeric'],
            'cess_rate' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer'],
        ]);

        $hsnCode = $this->hsnCodeService->createHsnCode($data);

        return $this->created('HSN code created', HsnCodeResource::make($hsnCode));
    }

    public function update(Request $request, HsnCode $hsnCode)
    {
        $data = $request->validate([
            'hsn' => ['sometimes', 'string', 'max:20', "unique:hsn_codes,hsn,{$hsnCode->id}"],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gst_rate' => ['sometimes', 'nullable', 'numeric'],
            'cgst_rate' => ['sometimes', 'nullable', 'numeric'],
            'sgst_rate' => ['sometimes', 'nullable', 'numeric'],
            'igst_rate' => ['sometimes', 'nullable', 'numeric'],
            'cess_rate' => ['sometimes', 'nullable', 'numeric'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $hsnCode = $this->hsnCodeService->updateHsnCode($hsnCode->id, $data);

        return $this->success('HSN code updated', HsnCodeResource::make($hsnCode));
    }

    public function destroy(HsnCode $hsnCode)
    {
        $this->hsnCodeService->deleteHsnCode($hsnCode->id);

        return $this->success('HSN code deleted');
    }
}

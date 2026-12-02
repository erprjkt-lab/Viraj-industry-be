<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\SupplierResource;
use App\Services\PartyService;
use Illuminate\Http\Request;

class SupplierController extends ApiController
{
    public function __construct(private PartyService $partyService)
    {
        $this->middleware($this->lookupPermission('read suppliers', 'suppliers'))->only(['index', 'show']);
        $this->middleware('permission:write suppliers')->only(['store']);
        $this->middleware('permission:modify suppliers')->only(['update']);
        $this->middleware('permission:delete suppliers')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $suppliers = $this->partyService->getPartiesByRole('supplier', (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Suppliers retrieved', SupplierResource::collection($suppliers), $suppliers);
    }

    public function show($id)
    {
        $supplier = $this->partyService->getPartyById('supplier', (int) $id);

        return $this->success('Supplier retrieved', SupplierResource::make($supplier));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'party_code' => ['nullable', 'string', 'max:20', 'unique:party_master,party_code'],
            'party_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:15', 'unique:party_master,mobile'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state_id' => ['nullable', 'integer'],
            'country_id' => ['nullable', 'integer'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:10'],
            'payment_terms' => ['nullable', 'string', 'max:100'],
            'credit_days' => ['nullable', 'integer'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:30'],
            'ifsc_code' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer'],
        ]);

        $supplier = $this->partyService->createParty($data, 'supplier');

        return $this->created('Supplier created', SupplierResource::make($supplier));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'party_code' => ['sometimes', 'string', 'max:20', "unique:party_master,party_code,{$id}"],
            'party_name' => ['sometimes', 'required', 'string', 'max:150'],
            'contact_person' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:15', "unique:party_master,mobile,{$id}"],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state_id' => ['sometimes', 'nullable', 'integer'],
            'country_id' => ['sometimes', 'nullable', 'integer'],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:10'],
            'gst_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'pan_number' => ['sometimes', 'nullable', 'string', 'max:10'],
            'payment_terms' => ['sometimes', 'nullable', 'string', 'max:100'],
            'credit_days' => ['sometimes', 'nullable', 'integer'],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'account_number' => ['sometimes', 'nullable', 'string', 'max:30'],
            'ifsc_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'remarks' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $supplier = $this->partyService->updateParty('supplier', (int) $id, $data);

        return $this->success('Supplier updated', SupplierResource::make($supplier));
    }

    public function destroy($id)
    {
        $this->partyService->deleteParty('supplier', (int) $id);

        return $this->success('Supplier deleted');
    }
}

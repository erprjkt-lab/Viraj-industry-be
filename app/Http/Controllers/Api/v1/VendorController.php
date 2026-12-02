<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\VendorResource;
use App\Services\PartyService;
use Illuminate\Http\Request;

class VendorController extends ApiController
{
    public function __construct(private PartyService $partyService)
    {
        $this->middleware($this->lookupPermission('read vendors', 'vendors'))->only(['index', 'show']);
        $this->middleware('permission:write vendors')->only(['store']);
        $this->middleware('permission:modify vendors')->only(['update']);
        $this->middleware('permission:delete vendors')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $vendors = $this->partyService->getPartiesByRole('vendor', (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Vendors retrieved', VendorResource::collection($vendors), $vendors);
    }

    public function show($id)
    {
        $vendor = $this->partyService->getPartyById('vendor', (int) $id);

        return $this->success('Vendor retrieved', VendorResource::make($vendor));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'party_code' => ['nullable', 'string', 'max:20', 'unique:party_master,party_code'],
            'party_name' => ['required', 'string', 'max:150'],
            'business_type' => ['nullable', 'string', 'in:Individual,Company'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:15', 'unique:party_master,mobile'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state_id' => ['nullable', 'integer'],
            'country_id' => ['nullable', 'integer'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'service_category' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:30'],
            'ifsc_code' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer'],
        ]);

        $vendor = $this->partyService->createParty($data, 'vendor');

        return $this->created('Vendor created', VendorResource::make($vendor));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'party_code' => ['sometimes', 'string', 'max:20', "unique:party_master,party_code,{$id}"],
            'party_name' => ['sometimes', 'required', 'string', 'max:150'],
            'business_type' => ['sometimes', 'nullable', 'string', 'in:Individual,Company'],
            'contact_person' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:15', "unique:party_master,mobile,{$id}"],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state_id' => ['sometimes', 'nullable', 'integer'],
            'country_id' => ['sometimes', 'nullable', 'integer'],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:10'],
            'gst_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'service_category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'account_number' => ['sometimes', 'nullable', 'string', 'max:30'],
            'ifsc_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'remarks' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $vendor = $this->partyService->updateParty('vendor', (int) $id, $data);

        return $this->success('Vendor updated', VendorResource::make($vendor));
    }

    public function destroy($id)
    {
        $this->partyService->deleteParty('vendor', (int) $id);

        return $this->success('Vendor deleted');
    }
}

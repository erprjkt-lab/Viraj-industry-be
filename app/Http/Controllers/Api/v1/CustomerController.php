<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CustomerResource;
use App\Services\PartyService;
use Illuminate\Http\Request;

class CustomerController extends ApiController
{
    public function __construct(private PartyService $partyService)
    {
        $this->middleware($this->lookupPermission('read customers', 'customers'))->only(['index', 'show']);
        $this->middleware('permission:write customers')->only(['store']);
        $this->middleware('permission:modify customers')->only(['update']);
        $this->middleware('permission:delete customers')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $status = $request->has('status') ? (int) $request->query('status') : null;
        $customers = $this->partyService->getPartiesByRole('customer', (int) $request->query('per_page', 15), $request->query('search'), $status);

        return $this->paginated('Customers retrieved', CustomerResource::collection($customers), $customers);
    }

    public function show($id)
    {
        $customer = $this->partyService->getPartyById('customer', (int) $id);

        return $this->success('Customer retrieved', CustomerResource::make($customer));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'party_code' => ['nullable', 'string', 'max:20', 'unique:party_master,party_code'],
            'party_name' => ['required', 'string', 'max:150'],
            'business_type' => ['nullable', 'string', 'in:Individual,Company'],
            'status' => ['nullable', 'integer'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'mobile' => ['required', 'string', 'max:15', 'unique:party_master,mobile'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state_id' => ['nullable', 'integer'],
            'country_id' => ['nullable', 'integer'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:10'],
            'gst_type' => ['nullable', 'string', 'in:Regular,Composition,Unregistered,Consumer,SEZ,Overseas'],
            'credit_limit' => ['nullable', 'numeric'],
            'credit_days' => ['nullable', 'integer'],
            'opening_balance' => ['nullable', 'numeric'],
            'payment_terms' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'branch_name' => ['nullable', 'string', 'max:100'],
            'account_holder_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:30'],
            'ifsc_code' => ['nullable', 'string', 'max:50'],
            'upi_id' => ['nullable', 'string', 'max:100'],
        ]);

        $customer = $this->partyService->createParty($data, 'customer');

        return $this->created('Customer created', CustomerResource::make($customer));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'party_code' => ['sometimes', 'string', 'max:20', "unique:party_master,party_code,{$id}"],
            'party_name' => ['sometimes', 'required', 'string', 'max:150'],
            'business_type' => ['sometimes', 'nullable', 'string', 'in:Individual,Company'],
            'status' => ['sometimes', 'nullable', 'integer'],
            'contact_person' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mobile' => ['sometimes', 'required', 'string', 'max:15', "unique:party_master,mobile,{$id}"],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'website' => ['sometimes', 'nullable', 'string', 'max:150'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state_id' => ['sometimes', 'nullable', 'integer'],
            'country_id' => ['sometimes', 'nullable', 'integer'],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:10'],
            'gst_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'pan_number' => ['sometimes', 'nullable', 'string', 'max:10'],
            'gst_type' => ['sometimes', 'nullable', 'string', 'in:Regular,Composition,Unregistered,Consumer,SEZ,Overseas'],
            'credit_limit' => ['sometimes', 'nullable', 'numeric'],
            'credit_days' => ['sometimes', 'nullable', 'integer'],
            'opening_balance' => ['sometimes', 'nullable', 'numeric'],
            'payment_terms' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'branch_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'account_holder_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'account_number' => ['sometimes', 'nullable', 'string', 'max:30'],
            'ifsc_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'upi_id' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $customer = $this->partyService->updateParty('customer', (int) $id, $data);

        return $this->success('Customer updated', CustomerResource::make($customer));
    }

    public function destroy($id)
    {
        $this->partyService->deleteParty('customer', (int) $id);

        return $this->success('Customer deleted');
    }
}

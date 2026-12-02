<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CompanyInfoResource;
use App\Services\CompanyInfoService;
use Illuminate\Http\Request;

class CompanyInfoController extends ApiController
{
    public function __construct(private CompanyInfoService $companyInfoService)
    {
        $this->middleware('permission:read company-info')->only(['show']);
        $this->middleware('permission:modify company-info')->only(['update']);
    }

    public function show()
    {
        return $this->success('Company info retrieved', CompanyInfoResource::make($this->companyInfoService->get()));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address_line1' => ['nullable', 'string', 'max:150'],
            'address_line2' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pan' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'footer_image' => ['nullable', 'image', 'max:2048'],
        ]);

        $logo = $request->file('logo');
        $footerImage = $request->file('footer_image');
        unset($data['logo'], $data['footer_image']);

        $company = $this->companyInfoService->update($data, $logo, $footerImage);

        return $this->success('Company info updated', CompanyInfoResource::make($company));
    }
}

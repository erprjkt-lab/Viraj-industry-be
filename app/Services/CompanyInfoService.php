<?php

namespace App\Services;

use App\Models\CompanyInfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CompanyInfoService
{
    public function get(): CompanyInfo
    {
        return CompanyInfo::current();
    }

    public function update(array $data, ?UploadedFile $logo = null, ?UploadedFile $footerImage = null): CompanyInfo
    {
        $company = CompanyInfo::first();

        if (! $company) {
            $company = new CompanyInfo();
        }

        if ($logo) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $data['logo_path'] = $logo->store('company', 'public');
        }

        if ($footerImage) {
            if ($company->footer_image_path) {
                Storage::disk('public')->delete($company->footer_image_path);
            }
            $data['footer_image_path'] = $footerImage->store('company', 'public');
        }

        $data['updated_by'] = Auth::id();

        $company->fill($data);
        $company->save();

        return $company;
    }
}

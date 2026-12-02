<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PartyMaster;

class PartyMasterSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        PartyMaster::insert([
            [
                'party_code' => 'CUST001',
                'party_name' => 'Acme Corporation',
                'business_type' => 'Company',
                'role' => 'customer',
                'contact_person' => 'John Doe',
                'mobile' => '9999999999',
                'email' => 'sales@acme.example',
                'website' => 'https://acme.example',
                'address' => '123 Customer Road',
                'country_id' => 0,
                'state_id' => 0,
                'city' => 'Metropolis',
                'pincode' => '400001',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'party_code' => 'SUPP001',
                'party_name' => 'SupplyOne Pvt Ltd',
                'business_type' => 'Company',
                'role' => 'supplier',
                'contact_person' => 'Jane Smith',
                'mobile' => '8888888888',
                'email' => 'procurement@supplyone.example',
                'website' => 'https://supplyone.example',
                'address' => '456 Supplier Lane',
                'country_id' => 0,
                'state_id' => 0,
                'city' => 'Industrial City',
                'pincode' => '400002',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'party_code' => 'VEND001',
                'party_name' => 'VendorWorks',
                'business_type' => 'Individual',
                'role' => 'vendor',
                'contact_person' => 'Vendor Person',
                'mobile' => '7777777777',
                'email' => 'vendor@vendorworks.example',
                'website' => 'https://vendorworks.example',
                'address' => '789 Vendor Street',
                'country_id' => 0,
                'state_id' => 0,
                'city' => 'Market Town',
                'pincode' => '400003',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();
        $this->call(PartyMasterSeeder::class);
        $this->call(ItemTypeSeeder::class);
        $this->call(UomSeeder::class);
        $this->call(ItemCategorySeeder::class);
        $this->call(MaterialGradeSeeder::class);
        $this->call(RejectionReasonSeeder::class);
        $this->call(CompanyInfoSeeder::class);
        $this->call(DepartmentDesignationShiftSeeder::class);
        $this->call(RolePermissionSeeder::class);
    }
}

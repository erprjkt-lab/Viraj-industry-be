<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the RBAC system.
     *
     * Old placeholder permissions/roles (view orders, create orders, etc.) are
     * retired — they never matched real modules and aren't referenced by
     * anything once the module registry lands.
     *
     * This seeder now:
     * 1. Creates the admin employee (if missing) and marks them as super-admin.
     * 2. Runs rbac:sync-modules to generate all menus + permissions from the
     *    config/rbac_modules.php registry and grant them to super-admins.
     */
    public function run(): void
    {
        // Create default admin employee
        $employee = Employee::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'username' => 'admin',
                'password' => Hash::make('password'),
            ]
        );

        // Mark as super-admin
        $employee->update(['is_super_admin' => true]);

        // Run the idempotent sync command — generates permissions from
        // config/rbac_modules.php and grants all to super-admins
        Artisan::call('rbac:sync-modules');
        $this->command->info(Artisan::output());
    }
}

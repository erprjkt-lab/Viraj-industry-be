<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Creates a second login, separate from admin@example.com, with the
     * same full access (is_super_admin grants every permission via
     * rbac:sync-modules — there's no separate "admin role" to copy).
     */
    public function run(): void
    {
        $employee = Employee::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User',
                'username' => 'user',
                'password' => Hash::make('password'),
            ]
        );

        $employee->update(['is_super_admin' => true]);

        Artisan::call('rbac:sync-modules');
        $this->command->info(Artisan::output());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReportPermissionAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_inventory_report_is_accessible_with_its_read_permission(): void
    {
        $permission = Permission::findOrCreate('read reports-inventory', 'api');
        $employee = Employee::create([
            'name' => 'Reports User',
            'email' => 'reports-' . Str::random(10) . '@example.com',
            'username' => 'reports-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $employee->syncPermissions([$permission]);

        Sanctum::actingAs($employee, ['*']);

        $this->getJson('/api/v1/reports/stock-ledger')->assertOk();
    }

    public function test_report_permission_does_not_grant_access_to_another_report_group(): void
    {
        $permission = Permission::findOrCreate('read reports-inventory', 'api');
        $employee = Employee::create([
            'name' => 'Reports User',
            'email' => 'reports-' . Str::random(10) . '@example.com',
            'username' => 'reports-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $employee->syncPermissions([$permission]);

        Sanctum::actingAs($employee, ['*']);

        $this->getJson('/api/v1/reports/sales-register')->assertForbidden();
    }
}

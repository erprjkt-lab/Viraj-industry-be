<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PurchaseLookupPermissionTest extends TestCase
{
    use DatabaseTransactions;

    private function employeeWithPermissions(array $permissions): Employee
    {
        $employee = Employee::create([
            'name' => 'Purchase User',
            'email' => 'purchase-' . Str::random(10) . '@example.com',
            'username' => 'purchase-' . Str::random(10),
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'api');
        }

        $employee->syncPermissions($permissions);
        Sanctum::actingAs($employee, ['*']);

        return $employee;
    }

    private function createSupplier(): PartyMaster
    {
        return PartyMaster::create([
            'party_code' => 'SUP-' . Str::random(8),
            'party_name' => 'Purchase Lookup Supplier',
            'role' => 'supplier',
            'status' => 1,
        ]);
    }

    private function createRawMaterial(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Purchase Lookup Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    public function test_purchase_order_access_allows_read_only_supplier_item_and_unit_lookups(): void
    {
        $employee = $this->employeeWithPermissions(['write purchase-orders']);
        $supplier = $this->createSupplier();
        $item = $this->createRawMaterial();

        $this->getJson('/api/v1/suppliers')
            ->assertOk()
            ->assertJsonFragment(['party_name' => $supplier->party_name]);
        $this->getJson('/api/v1/raw-materials')
            ->assertOk()
            ->assertJsonFragment(['item_name' => $item->item_name]);
        $this->getJson('/api/v1/uom-master')->assertOk();

        $this->assertFalse($employee->hasDirectPermission('read suppliers'));
        $this->postJson('/api/v1/suppliers', [])->assertForbidden();
        $this->postJson('/api/v1/raw-materials', [])->assertForbidden();
    }

    public function test_grn_access_allows_read_only_supplier_item_and_receiving_lookups(): void
    {
        $employee = $this->employeeWithPermissions(['write grn']);

        $this->getJson('/api/v1/suppliers')->assertOk();
        $this->getJson('/api/v1/raw-materials')->assertOk();
        $this->getJson('/api/v1/locations')->assertOk();
        $this->getJson('/api/v1/material-grades')->assertOk();

        $this->assertFalse($employee->hasDirectPermission('read suppliers'));
        $this->postJson('/api/v1/suppliers', [])->assertForbidden();
        $this->postJson('/api/v1/material-grades', [])->assertForbidden();
    }

    public function test_users_without_purchase_or_master_read_permissions_cannot_access_lookups(): void
    {
        $this->employeeWithPermissions([]);

        $this->getJson('/api/v1/suppliers')->assertForbidden();
        $this->getJson('/api/v1/raw-materials')->assertForbidden();
    }

    public function test_sales_order_access_allows_required_read_only_lookups(): void
    {
        $employee = $this->employeeWithPermissions(['write sales-orders']);
        $customer = PartyMaster::create([
            'party_code' => 'CUS-' . Str::random(8),
            'party_name' => 'Sales Lookup Customer',
            'role' => 'customer',
            'status' => 1,
        ]);
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Sales Lookup Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->getJson('/api/v1/customers')
            ->assertOk()
            ->assertJsonFragment(['party_name' => $customer->party_name]);
        $this->getJson('/api/v1/finished-goods')
            ->assertOk()
            ->assertJsonFragment(['item_name' => $item->item_name]);
        $this->getJson('/api/v1/raw-materials')->assertForbidden();
        $this->getJson('/api/v1/uom-master')->assertOk();

        $this->assertFalse($employee->hasDirectPermission('read customers'));
        $this->postJson('/api/v1/customers', [])->assertForbidden();
    }

    public function test_inventory_and_employee_forms_can_read_their_master_lookups(): void
    {
        $this->employeeWithPermissions(['write stock-transfer']);

        $this->getJson('/api/v1/locations')->assertOk();
        $this->getJson('/api/v1/raw-materials')->assertOk();
        $this->postJson('/api/v1/locations', [])->assertForbidden();

        $this->employeeWithPermissions(['write employees']);

        $this->getJson('/api/v1/departments')->assertOk();
        $this->getJson('/api/v1/designations')->assertOk();
        $this->getJson('/api/v1/shifts')->assertOk();
        $this->postJson('/api/v1/departments', [])->assertForbidden();
    }

    public function test_item_master_access_allows_read_only_item_setup_lookups(): void
    {
        $this->employeeWithPermissions(['write raw-materials']);

        $this->getJson('/api/v1/item-categories')->assertOk();
        $this->getJson('/api/v1/hsn-codes')->assertOk();
        $this->getJson('/api/v1/material-grades')->assertOk();
        $this->getJson('/api/v1/uom-master')->assertOk();
        $this->getJson('/api/v1/item-types')->assertOk();

        $this->postJson('/api/v1/item-categories', [])->assertForbidden();
        $this->postJson('/api/v1/hsn-codes', [])->assertForbidden();
    }

    public function test_job_card_challan_access_allows_read_only_vendor_and_process_lookups(): void
    {
        $this->employeeWithPermissions(['write job-card-challans']);

        $this->getJson('/api/v1/vendors')->assertOk();
        $this->getJson('/api/v1/processes')->assertOk();
        $this->getJson('/api/v1/locations')->assertOk();

        $this->postJson('/api/v1/vendors', [])->assertForbidden();
        $this->postJson('/api/v1/processes', [])->assertForbidden();
    }
}

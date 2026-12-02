<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Menu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmployeeMenuPermissionApiTest extends TestCase
{
    use DatabaseTransactions;

    private Employee $admin;
    private Employee $target;
    private Menu $menuA;
    private Menu $menuB;

    protected function setUp(): void
    {
        parent::setUp();

        // Create permissions for two test modules
        foreach (['read', 'write', 'modify', 'delete', 'approve'] as $action) {
            Permission::firstOrCreate(['name' => "{$action} test-module-a", 'guard_name' => 'api']);
            Permission::firstOrCreate(['name' => "{$action} test-module-b", 'guard_name' => 'api']);
        }

        // Create test menus
        $this->menuA = Menu::create([
            'name' => 'Test Module A',
            'module_key' => 'test-module-a',
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'sequence' => 1,
            'is_active' => true,
        ]);

        $this->menuB = Menu::create([
            'name' => 'Test Module B',
            'module_key' => 'test-module-b',
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'sequence' => 2,
            'is_active' => true,
        ]);

        // Create admin employee with required permissions
        $this->admin = Employee::create([
            'name' => 'Admin',
            'email' => 'admin-' . Str::random(10) . '@example.com',
            'username' => 'admin-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        // Admin needs 'modify menus' permission to use the grant endpoint,
        // and 'read menus' for the tree-listing endpoints
        Permission::firstOrCreate(['name' => 'modify menus', 'guard_name' => 'api']);
        Permission::firstOrCreate(['name' => 'read menus', 'guard_name' => 'api']);
        $this->admin->givePermissionTo(['modify menus', 'read menus']);

        // Target employee whose permissions we'll be managing
        $this->target = Employee::create([
            'name' => 'Target Employee',
            'email' => 'target-' . Str::random(10) . '@example.com',
            'username' => 'target-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($this->admin, ['*']);
    }

    public function test_can_grant_permissions_for_a_menu(): void
    {
        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'write']]
        );

        $response->assertOk();
        $response->assertJsonFragment(['granted_actions' => ['read', 'write']]);

        // Verify the target employee actually has those permissions
        $this->target->forgetCachedPermissions();
        $this->assertTrue($this->target->hasDirectPermission('read test-module-a'));
        $this->assertTrue($this->target->hasDirectPermission('write test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('modify test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('delete test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('approve test-module-a'));
    }

    public function test_granting_menu_b_does_not_touch_menu_a(): void
    {
        // First, grant permissions on Menu A
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'write', 'modify']]
        )->assertOk();

        // Now grant permissions on Menu B
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuB->id}/permissions",
            ['actions' => ['read', 'approve']]
        )->assertOk();

        // Verify Menu A permissions are UNTOUCHED
        $this->target->forgetCachedPermissions();
        $this->assertTrue($this->target->hasDirectPermission('read test-module-a'));
        $this->assertTrue($this->target->hasDirectPermission('write test-module-a'));
        $this->assertTrue($this->target->hasDirectPermission('modify test-module-a'));

        // Verify Menu B permissions are correct
        $this->assertTrue($this->target->hasDirectPermission('read test-module-b'));
        $this->assertTrue($this->target->hasDirectPermission('approve test-module-b'));
        $this->assertFalse($this->target->hasDirectPermission('write test-module-b'));
    }

    public function test_can_revoke_permissions_by_sending_reduced_action_set(): void
    {
        // Grant full permissions first
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'write', 'modify', 'delete', 'approve']]
        )->assertOk();

        // Now reduce to read-only
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read']]
        )->assertOk();

        $this->target->forgetCachedPermissions();
        $this->assertTrue($this->target->hasDirectPermission('read test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('write test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('modify test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('delete test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('approve test-module-a'));
    }

    public function test_can_revoke_all_permissions_by_sending_empty_actions(): void
    {
        // Grant permissions first
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'write']]
        )->assertOk();

        // Revoke all by sending empty
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => []]
        )->assertOk();

        $this->target->forgetCachedPermissions();
        $this->assertFalse($this->target->hasDirectPermission('read test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('write test-module-a'));
    }

    public function test_rejects_invalid_action(): void
    {
        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'invalid_action']]
        );

        $response->assertUnprocessable();
    }

    public function test_rejects_actions_not_supported_by_menu(): void
    {
        // Create a menu that only supports read and write
        $limitedMenu = Menu::create([
            'name' => 'Limited Module',
            'module_key' => 'test-limited',
            'actions' => ['read', 'write'],
            'sequence' => 3,
            'is_active' => true,
        ]);

        Permission::firstOrCreate(['name' => 'read test-limited', 'guard_name' => 'api']);
        Permission::firstOrCreate(['name' => 'write test-limited', 'guard_name' => 'api']);

        // Try to grant 'approve' which isn't in the menu's actions
        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$limitedMenu->id}/permissions",
            ['actions' => ['read', 'approve']]
        );

        $response->assertUnprocessable();
    }

    public function test_get_menu_permissions_returns_current_state(): void
    {
        // Grant some permissions
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'modify']]
        )->assertOk();

        // Retrieve them
        $response = $this->getJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions"
        );

        $response->assertOk();
        $response->assertJsonFragment([
            'granted_actions' => ['read', 'modify'],
            'module_key' => 'test-module-a',
        ]);
    }

    public function test_folder_menu_rejects_permission_grant(): void
    {
        $folderMenu = Menu::create([
            'name' => 'Folder Menu',
            'module_key' => null,
            'actions' => null,
            'sequence' => 99,
            'is_active' => true,
        ]);

        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$folderMenu->id}/permissions",
            ['actions' => ['read']]
        );

        $response->assertUnprocessable();
    }

    public function test_can_grant_permissions_for_multiple_menus_in_one_save(): void
    {
        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/permissions",
            ['menus' => [
                ['menu_id' => $this->menuA->id, 'actions' => ['read', 'write']],
                ['menu_id' => $this->menuB->id, 'actions' => ['read', 'approve']],
            ]]
        );

        $response->assertOk();
        $response->assertJsonFragment(['menu_id' => $this->menuA->id, 'granted_actions' => ['read', 'write']]);
        $response->assertJsonFragment(['menu_id' => $this->menuB->id, 'granted_actions' => ['read', 'approve']]);

        $this->target->forgetCachedPermissions();
        $this->assertTrue($this->target->hasDirectPermission('read test-module-a'));
        $this->assertTrue($this->target->hasDirectPermission('write test-module-a'));
        $this->assertTrue($this->target->hasDirectPermission('read test-module-b'));
        $this->assertTrue($this->target->hasDirectPermission('approve test-module-b'));
        $this->assertFalse($this->target->hasDirectPermission('write test-module-b'));
    }

    public function test_bulk_grant_is_all_or_nothing_on_a_bad_menu_id(): void
    {
        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/permissions",
            ['menus' => [
                ['menu_id' => $this->menuA->id, 'actions' => ['read', 'write']],
                ['menu_id' => 999999, 'actions' => ['read']],
            ]]
        );

        $response->assertUnprocessable();

        // Menu A's grant must have been rolled back too — nothing half-applied.
        $this->target->forgetCachedPermissions();
        $this->assertFalse($this->target->hasDirectPermission('read test-module-a'));
        $this->assertFalse($this->target->hasDirectPermission('write test-module-a'));
    }

    public function test_menu_tree_lists_every_menu_unfiltered(): void
    {
        $response = $this->getJson('/api/v1/menus/tree');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $this->menuA->id, 'module_key' => 'test-module-a']);
        $response->assertJsonFragment(['id' => $this->menuB->id, 'module_key' => 'test-module-b']);
    }

    public function test_employee_menu_tree_shows_granted_actions_per_menu(): void
    {
        $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read', 'write']]
        )->assertOk();

        $response = $this->getJson("/api/v1/employees/{$this->target->id}/menus");

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $this->menuA->id,
            'module_key' => 'test-module-a',
            'available_actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'granted_actions' => ['read', 'write'],
        ]);
        $response->assertJsonFragment([
            'id' => $this->menuB->id,
            'module_key' => 'test-module-b',
            'granted_actions' => [],
        ]);
    }

    public function test_unauthorized_user_cannot_grant_permissions(): void
    {
        // Create a non-admin employee
        $nonAdmin = Employee::create([
            'name' => 'Non-Admin',
            'email' => 'nonadmin-' . Str::random(10) . '@example.com',
            'username' => 'nonadmin-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($nonAdmin, ['*']);

        $response = $this->postJson(
            "/api/v1/employees/{$this->target->id}/menus/{$this->menuA->id}/permissions",
            ['actions' => ['read']]
        );

        $response->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $employee = Employee::create([
            'name' => 'Test User',
            'email' => 'test-' . Str::random(10) . '@example.com',
            'username' => 'test-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($employee, ['*']);
    }

    protected function createLocation(array $overrides = []): array
    {
        return $this->postJson('/api/v1/locations', array_merge([
            'code' => 'WH-' . Str::random(8),
            'name' => 'Main Warehouse',
        ], $overrides))->json('data');
    }

    public function test_creates_a_top_level_location(): void
    {
        $code = 'WH-' . Str::random(8);

        $this->postJson('/api/v1/locations', ['code' => $code, 'name' => 'Main Warehouse'])
            ->assertStatus(201)
            ->assertJsonPath('data.code', $code)
            ->assertJsonPath('data.parent_location_id', null)
            ->assertJsonPath('data.location_type', 0)
            ->assertJsonPath('data.is_active', true);
    }

    public function test_creates_a_nested_location_under_a_parent(): void
    {
        $warehouse = $this->createLocation();

        $this->postJson('/api/v1/locations', [
            'code' => 'RACK-' . Str::random(8),
            'name' => 'Rack 1',
            'parent_location_id' => $warehouse['id'],
        ])->assertStatus(201)
            ->assertJsonPath('data.parent_location_id', $warehouse['id']);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->createLocation(['code' => 'DUP-01']);

        $this->postJson('/api/v1/locations', ['code' => 'DUP-01', 'name' => 'Another'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_creating_a_system_type_location_is_rejected(): void
    {
        $this->postJson('/api/v1/locations', [
            'code' => 'QC-01',
            'name' => 'QC Hold',
            'location_type' => 1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('location_type');
    }

    public function test_update_is_blocked_for_system_type_location(): void
    {
        $location = $this->createLocation(['code' => 'SYS-01']);

        \App\Models\Location::where('id', $location['id'])->update(['location_type' => 1]);

        $this->putJson("/api/v1/locations/{$location['id']}", ['name' => 'Renamed'])
            ->assertStatus(409);
    }

    public function test_update_rejects_self_as_parent(): void
    {
        $location = $this->createLocation(['code' => 'SELF-01']);

        $this->putJson("/api/v1/locations/{$location['id']}", ['parent_location_id' => $location['id']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('parent_location_id');
    }

    public function test_update_rejects_a_descendant_as_parent(): void
    {
        $parent = $this->createLocation(['code' => 'PARENT-01']);
        $child = $this->createLocation(['code' => 'CHILD-01', 'parent_location_id' => $parent['id']]);

        $this->putJson("/api/v1/locations/{$parent['id']}", ['parent_location_id' => $child['id']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('parent_location_id');
    }

    public function test_list_is_filterable_by_parent_location_id(): void
    {
        $parent = $this->createLocation(['code' => 'LIST-PARENT']);
        $this->createLocation(['code' => 'LIST-CHILD', 'parent_location_id' => $parent['id']]);
        $this->createLocation(['code' => 'LIST-OTHER']);

        $this->getJson("/api/v1/locations?parent_location_id={$parent['id']}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'LIST-CHILD');
    }

    public function test_list_with_empty_parent_location_id_returns_only_top_level_locations(): void
    {
        $parent = $this->createLocation(['code' => 'ROOT-PARENT']);
        $this->createLocation(['code' => 'ROOT-CHILD', 'parent_location_id' => $parent['id']]);

        $response = $this->getJson('/api/v1/locations?parent_location_id=')
            ->assertStatus(200);

        $codes = array_column($response->json('data'), 'code');

        $this->assertContains('ROOT-PARENT', $codes);
        $this->assertNotContains('ROOT-CHILD', $codes);
    }

    public function test_list_without_filter_returns_all_levels(): void
    {
        $parent = $this->createLocation(['code' => 'ALL-PARENT']);
        $this->createLocation(['code' => 'ALL-CHILD', 'parent_location_id' => $parent['id']]);

        $response = $this->getJson('/api/v1/locations')
            ->assertStatus(200);

        $codes = array_column($response->json('data'), 'code');

        $this->assertContains('ALL-PARENT', $codes);
        $this->assertContains('ALL-CHILD', $codes);
    }

    public function test_tree_returns_nested_children(): void
    {
        $parent = $this->createLocation(['code' => 'TREE-PARENT']);
        $this->createLocation(['code' => 'TREE-CHILD', 'parent_location_id' => $parent['id']]);

        $this->getJson("/api/v1/locations/{$parent['id']}/tree")
            ->assertStatus(200)
            ->assertJsonPath('data.code', 'TREE-PARENT')
            ->assertJsonPath('data.children.0.code', 'TREE-CHILD');
    }

    public function test_deactivate_is_blocked_when_children_exist(): void
    {
        $parent = $this->createLocation(['code' => 'DEACT-PARENT']);
        $this->createLocation(['code' => 'DEACT-CHILD', 'parent_location_id' => $parent['id']]);

        $this->patchJson("/api/v1/locations/{$parent['id']}/deactivate")
            ->assertStatus(409);
    }

    public function test_deactivate_is_blocked_for_system_type_location(): void
    {
        $location = $this->createLocation(['code' => 'DEACT-SYS']);

        \App\Models\Location::where('id', $location['id'])->update(['location_type' => 2]);

        $this->patchJson("/api/v1/locations/{$location['id']}/deactivate")
            ->assertStatus(409);
    }

    public function test_deactivate_succeeds_for_a_leaf_location(): void
    {
        $location = $this->createLocation(['code' => 'DEACT-LEAF']);

        $this->patchJson("/api/v1/locations/{$location['id']}/deactivate")
            ->assertStatus(200)
            ->assertJsonPath('data.is_active', false);
    }

    public function test_delete_is_blocked_when_children_exist(): void
    {
        $parent = $this->createLocation(['code' => 'DEL-PARENT']);
        $this->createLocation(['code' => 'DEL-CHILD', 'parent_location_id' => $parent['id']]);

        $this->deleteJson("/api/v1/locations/{$parent['id']}")
            ->assertStatus(409);
    }

    public function test_delete_is_blocked_for_system_type_location(): void
    {
        $location = $this->createLocation(['code' => 'DEL-SYS']);

        \App\Models\Location::where('id', $location['id'])->update(['location_type' => 1]);

        $this->deleteJson("/api/v1/locations/{$location['id']}")
            ->assertStatus(409);
    }

    public function test_delete_succeeds_and_hides_the_location_from_listing(): void
    {
        $location = $this->createLocation(['code' => 'DEL-LEAF']);

        $this->deleteJson("/api/v1/locations/{$location['id']}")
            ->assertStatus(200);

        $this->getJson("/api/v1/locations/{$location['id']}")
            ->assertStatus(404);

        $codes = array_column($this->getJson('/api/v1/locations?per_page=100')->json('data'), 'code');
        $this->assertNotContains('DEL-LEAF', $codes);

        $this->assertSoftDeleted('location_master', ['id' => $location['id']]);
    }
}

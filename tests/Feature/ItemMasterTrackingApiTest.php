<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemMasterTrackingApiTest extends TestCase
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

    public function test_create_raw_material_without_tracking_fields_defaults_to_false(): void
    {
        $this->postJson('/api/v1/raw-materials', ['item_name' => 'Steel Coil'])
            ->assertStatus(201)
            ->assertJsonPath('data.batch_tracking', false)
            ->assertJsonPath('data.heat_tracking', false)
            ->assertJsonPath('data.serial_tracking', false);
    }

    public function test_create_raw_material_with_independent_tracking_combination(): void
    {
        $this->postJson('/api/v1/raw-materials', [
            'item_name' => 'Heat Treated Bar',
            'batch_tracking' => false,
            'heat_tracking' => true,
            'serial_tracking' => false,
        ])->assertStatus(201)
            ->assertJsonPath('data.batch_tracking', false)
            ->assertJsonPath('data.heat_tracking', true)
            ->assertJsonPath('data.serial_tracking', false);
    }

    public function test_create_finished_good_with_all_tracking_enabled(): void
    {
        $this->postJson('/api/v1/finished-goods', [
            'item_name' => 'Precision Assembly',
            'batch_tracking' => true,
            'heat_tracking' => true,
            'serial_tracking' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.batch_tracking', true)
            ->assertJsonPath('data.heat_tracking', true)
            ->assertJsonPath('data.serial_tracking', true);
    }

    public function test_update_toggles_a_single_tracking_field_independently(): void
    {
        $item = $this->postJson('/api/v1/consumables', ['item_name' => 'Lubricant'])
            ->json('data');

        $this->putJson("/api/v1/consumables/{$item['id']}", ['serial_tracking' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.batch_tracking', false)
            ->assertJsonPath('data.heat_tracking', false)
            ->assertJsonPath('data.serial_tracking', true);
    }

    public function test_invalid_tracking_value_is_rejected(): void
    {
        $this->postJson('/api/v1/machines', [
            'item_name' => 'CNC Machine',
            'batch_tracking' => 'not-a-boolean',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('batch_tracking');
    }

    public function test_list_response_includes_tracking_fields(): void
    {
        $this->postJson('/api/v1/packing-materials', [
            'item_name' => 'Carton Box', 'batch_tracking' => true,
        ])->assertStatus(201);

        $this->getJson('/api/v1/packing-materials')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['batch_tracking', 'heat_tracking', 'serial_tracking']]]);
    }

    public function test_pre_existing_item_without_tracking_data_still_returns_and_updates_successfully(): void
    {
        // Simulate an item that existed before this feature: no tracking columns touched at insert time.
        $legacy = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_GAUGE_INSTRUMENT,
            'item_code' => 'GI-LEGACY-001',
            'item_name' => 'Legacy Caliper',
        ]);

        $this->getJson("/api/v1/gauge-instruments/{$legacy->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.item_code', 'GI-LEGACY-001')
            ->assertJsonPath('data.batch_tracking', false)
            ->assertJsonPath('data.heat_tracking', false)
            ->assertJsonPath('data.serial_tracking', false);

        $this->putJson("/api/v1/gauge-instruments/{$legacy->id}", ['heat_tracking' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.heat_tracking', true);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InspectionParameterApiTest extends TestCase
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

    protected function createItem(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function createProcess(string $label): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => $label . ' ' . Str::random(8),
        ])->json('data.id');
    }

    public function test_inspection_parameter_can_be_created_updated_and_deleted(): void
    {
        $item = $this->createItem();
        $process = $this->createProcess('Inspection');

        $parameter = $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 1,
            'parameter' => 'Outer Diameter',
            'specification' => '10 +/- 0.1',
            'min' => 9.9,
            'max' => 10.1,
            'instrument' => 'Vernier Caliper',
            'char_class' => 'CC',
            'frequency' => 1,
            'freq_unit' => 'Lot',
            'control_method' => 'SPC,Visual',
        ])->assertStatus(201)
            ->assertJsonPath('data.item_id', $item->id)
            ->assertJsonPath('data.process_id', $process)
            ->assertJsonPath('data.parameter', 'Outer Diameter')
            ->assertJsonPath('data.min', '9.9000')
            ->assertJsonPath('data.max', '10.1000')
            ->assertJsonPath('data.status', 1)
            ->json('data');

        $this->putJson("/api/v1/inspection-parameters/{$parameter['id']}", [
            'max' => 10.2,
        ])->assertStatus(200)
            ->assertJsonPath('data.max', '10.2000');

        $this->deleteJson("/api/v1/inspection-parameters/{$parameter['id']}")->assertStatus(200);

        $this->assertSoftDeleted('inspection_parameters', ['id' => $parameter['id']]);
    }

    public function test_inspection_parameters_are_listed_per_item(): void
    {
        $item = $this->createItem();
        $other = $this->createItem();
        $process = $this->createProcess('Machining');

        $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 2,
            'parameter' => 'Spindle Speed',
            'specification' => '1200 RPM',
        ])->assertStatus(201);

        $this->postJson("/api/v1/items/{$other->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 2,
            'parameter' => 'Feed Rate',
            'specification' => '0.2 mm/rev',
        ])->assertStatus(201);

        $response = $this->getJson("/api/v1/items/{$item->id}/inspection-parameters");

        $response->assertStatus(200)->assertJsonCount(1, 'data');
        $this->assertEquals('Spindle Speed', $response->json('data.0.parameter'));
    }

    public function test_max_must_be_greater_than_or_equal_to_min(): void
    {
        $item = $this->createItem();
        $process = $this->createProcess('Inspection');

        $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 1,
            'parameter' => 'Length',
            'specification' => '100mm',
            'min' => 10,
            'max' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('errors.max.0', 'The max field must be greater than or equal to 10.');
    }

    public function test_freq_unit_only_accepts_hrs_or_lot(): void
    {
        $item = $this->createItem();
        $process = $this->createProcess('Inspection');

        $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 1,
            'parameter' => 'Hardness',
            'specification' => '45-50 HRC',
            'freq_unit' => 'Days',
        ])->assertStatus(422)
            ->assertJsonPath('errors.freq_unit.0', 'The selected freq unit is invalid.');
    }
}

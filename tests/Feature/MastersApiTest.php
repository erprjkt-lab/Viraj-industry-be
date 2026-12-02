<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Uom;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MastersApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Uom $uom;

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

        $this->uom = Uom::create([
            'name' => 'Kilogram',
            'code' => 'KG-' . Str::random(6),
            'status' => 1,
        ]);
    }

    protected function createItem(array $overrides = []): ItemMaster
    {
        return ItemMaster::create(array_merge([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $overrides));
    }

    protected function processName(string $label): string
    {
        return $label . ' ' . Str::random(8);
    }

    // -----------------------------------------------------------------
    // Process master
    // -----------------------------------------------------------------

    public function test_process_can_be_created(): void
    {
        $name = $this->processName('Cutting');

        $response = $this->postJson('/api/v1/processes', [
            'process_name' => $name,
            'process_code' => 'CUT',
            'cycle_time' => 30,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.process_name', $name)
            ->assertJsonPath('data.cycle_time', 30)
            ->assertJsonPath('data.status', 1);
    }

    public function test_process_name_must_be_unique(): void
    {
        $name = $this->processName('Machining');

        $this->postJson('/api/v1/processes', ['process_name' => $name])->assertStatus(201);

        $this->postJson('/api/v1/processes', ['process_name' => $name])
            ->assertStatus(422)
            ->assertJsonPath('errors.process_name.0', 'The process name has already been taken.');
    }

    public function test_process_list_can_be_filtered_by_status(): void
    {
        $activeName = $this->processName('Active Process');
        $inactiveName = $this->processName('Inactive Process');

        $this->postJson('/api/v1/processes', ['process_name' => $activeName])->assertStatus(201);
        $this->postJson('/api/v1/processes', ['process_name' => $inactiveName, 'status' => 0])->assertStatus(201);

        $response = $this->getJson('/api/v1/processes?status=0');

        $response->assertStatus(200);
        $names = collect($response->json('data'))->pluck('process_name');
        $this->assertTrue($names->contains($inactiveName));
        $this->assertFalse($names->contains($activeName));
    }

    public function test_process_can_be_updated_and_deleted(): void
    {
        $process = $this->postJson('/api/v1/processes', ['process_name' => $this->processName('Heat Treat')])->json('data');

        $this->putJson("/api/v1/processes/{$process['id']}", ['process_code' => 'HT'])
            ->assertStatus(200)
            ->assertJsonPath('data.process_code', 'HT');

        $this->deleteJson("/api/v1/processes/{$process['id']}")->assertStatus(200);

        $this->assertSoftDeleted('processes', ['id' => $process['id']]);
    }

    // -----------------------------------------------------------------
    // Item process route
    // -----------------------------------------------------------------

    public function test_defining_a_route_rejects_an_inactive_process(): void
    {
        $item = $this->createItem();
        $inactiveProcess = $this->postJson('/api/v1/processes', [
            'process_name' => $this->processName('Inspection'),
            'status' => 0,
        ])->json('data');

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $inactiveProcess['id']]],
        ])->assertStatus(422)
            ->assertJsonPath('errors.steps.0', "process_id {$inactiveProcess['id']} is not an active process.");
    }

    public function test_defining_a_route_assigns_sequential_step_numbers_and_honors_cycle_time_override(): void
    {
        $item = $this->createItem();
        $machining = $this->postJson('/api/v1/processes', [
            'process_name' => $this->processName('Machining'),
            'cycle_time' => 60,
        ])->json('data');
        $cutting = $this->postJson('/api/v1/processes', [
            'process_name' => $this->processName('Cutting'),
            'cycle_time' => 30,
        ])->json('data');

        $response = $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [
                ['process_id' => $machining['id'], 'cycle_time_seconds' => 45],
                ['process_id' => $cutting['id']],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.0.sequence_no', 1)
            ->assertJsonPath('data.0.process_id', $machining['id'])
            ->assertJsonPath('data.0.cycle_time_seconds', 45) // item-level override wins
            ->assertJsonPath('data.1.sequence_no', 2)
            ->assertJsonPath('data.1.process_id', $cutting['id'])
            ->assertJsonPath('data.1.cycle_time_seconds', 30); // falls back to process default
    }

    public function test_redefining_a_route_deactivates_the_previous_active_steps(): void
    {
        $item = $this->createItem();
        $processA = $this->postJson('/api/v1/processes', ['process_name' => $this->processName('Process A')])->json('data');
        $processB = $this->postJson('/api/v1/processes', ['process_name' => $this->processName('Process B')])->json('data');

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $processA['id']], ['process_id' => $processB['id']]],
        ])->assertStatus(201);

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $processB['id']]],
        ])->assertStatus(201);

        $active = $this->getJson("/api/v1/items/{$item->id}/process-route")->json('data');
        $this->assertCount(1, $active);
        $this->assertEquals($processB['id'], $active[0]['process_id']);

        $this->assertEquals(3, \App\Models\ItemProcessRoute::where('item_id', $item->id)->count());
        $this->assertDatabaseHas('item_process_routes', ['item_id' => $item->id, 'process_id' => $processA['id'], 'status' => 0]);
        $this->assertDatabaseHas('item_process_routes', ['item_id' => $item->id, 'process_id' => $processB['id'], 'status' => 0]);
        $this->assertDatabaseHas('item_process_routes', ['item_id' => $item->id, 'process_id' => $processB['id'], 'status' => 1]);
    }

    public function test_route_can_be_deactivated_without_replacement(): void
    {
        $item = $this->createItem();
        $process = $this->postJson('/api/v1/processes', ['process_name' => $this->processName('Packing')])->json('data');

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $process['id']]],
        ])->assertStatus(201);

        $this->deleteJson("/api/v1/items/{$item->id}/process-route")->assertStatus(200);

        $this->getJson("/api/v1/items/{$item->id}/process-route")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    // -----------------------------------------------------------------
    // Item BOM
    // -----------------------------------------------------------------

    public function test_bom_line_rejects_self_reference(): void
    {
        $item = $this->createItem();

        $this->postJson("/api/v1/items/{$item->id}/bom", [
            'component_item_id' => $item->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.component_item_id.0', 'An item cannot be a component of itself.');
    }

    public function test_bom_line_can_be_created_updated_and_deleted(): void
    {
        $item = $this->createItem();
        $component = $this->createItem(['item_name' => 'Raw Component']);

        $bomLine = $this->postJson("/api/v1/items/{$item->id}/bom", [
            'component_item_id' => $component->id,
            'quantity_per_unit' => 2.5,
            'uom_id' => $this->uom->id,
            'scrap_allowance_percent' => 5,
        ])->assertStatus(201)
            ->assertJsonPath('data.component_item_id', $component->id)
            ->assertJsonPath('data.quantity_per_unit', '2.5000')
            ->json('data');

        $this->putJson("/api/v1/item-bom/{$bomLine['id']}", ['quantity_per_unit' => 3])
            ->assertStatus(200)
            ->assertJsonPath('data.quantity_per_unit', '3.0000');

        $this->deleteJson("/api/v1/item-bom/{$bomLine['id']}")->assertStatus(200);

        $this->assertSoftDeleted('item_bom', ['id' => $bomLine['id']]);
    }

    public function test_bom_rejects_a_component_chain_that_would_become_circular(): void
    {
        $itemA = $this->createItem(['item_name' => 'Item A']);
        $itemB = $this->createItem(['item_name' => 'Item B']);
        $itemC = $this->createItem(['item_name' => 'Item C']);

        // A -> B
        $this->postJson("/api/v1/items/{$itemA->id}/bom", [
            'component_item_id' => $itemB->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
        ])->assertStatus(201);

        // B -> C
        $this->postJson("/api/v1/items/{$itemB->id}/bom", [
            'component_item_id' => $itemC->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
        ])->assertStatus(201);

        // C -> A would close the loop A -> B -> C -> A
        $this->postJson("/api/v1/items/{$itemC->id}/bom", [
            'component_item_id' => $itemA->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.component_item_id.0', 'This component would create a circular BOM reference.');
    }

    public function test_bom_list_returns_lines_for_the_item(): void
    {
        $item = $this->createItem();
        $component1 = $this->createItem(['item_name' => 'Component 1']);
        $component2 = $this->createItem(['item_name' => 'Component 2']);

        $this->postJson("/api/v1/items/{$item->id}/bom", [
            'component_item_id' => $component1->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
        ])->assertStatus(201);

        $this->postJson("/api/v1/items/{$item->id}/bom", [
            'component_item_id' => $component2->id,
            'quantity_per_unit' => 2,
            'uom_id' => $this->uom->id,
        ])->assertStatus(201);

        $this->getJson("/api/v1/items/{$item->id}/bom")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}

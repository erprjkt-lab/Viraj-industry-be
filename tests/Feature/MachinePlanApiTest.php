<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MachinePlanApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Location $location;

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

        $this->location = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Store',
            'is_active' => true,
        ]);
    }

    protected function createMachine(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_MACHINE,
            'item_code' => 'MC-' . Str::random(8),
            'item_name' => 'CNC Lathe',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function createJobCard(int $processId): array
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $processId]],
        ])->assertStatus(201);

        return $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');
    }

    protected function createProcess(): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => 'Machining ' . Str::random(8),
        ])->json('data.id');
    }

    public function test_machine_plan_can_be_created_and_status_advanced(): void
    {
        $process = $this->createProcess();
        $jobCard = $this->createJobCard($process);
        $machine = $this->createMachine();

        $plan = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/machine-plans", [
            'machine_id' => $machine->id,
            'process_id' => $process,
            'sequence_no' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 0)
            ->json('data');

        $this->patchJson("/api/v1/machine-plans/{$plan['id']}/status", ['status' => 1])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1);

        $this->patchJson("/api/v1/machine-plans/{$plan['id']}/status", ['status' => 2])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 2);
    }

    public function test_machine_plan_rejects_a_non_machine_item(): void
    {
        $process = $this->createProcess();
        $jobCard = $this->createJobCard($process);

        $notAMachine = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Steel Bar',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/machine-plans", [
            'machine_id' => $notAMachine->id,
            'process_id' => $process,
            'sequence_no' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.machine_id.0', 'The selected item is not a machine.');
    }

    public function test_machine_plan_status_moves_forward_only(): void
    {
        $process = $this->createProcess();
        $jobCard = $this->createJobCard($process);
        $machine = $this->createMachine();

        $plan = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/machine-plans", [
            'machine_id' => $machine->id,
            'process_id' => $process,
            'sequence_no' => 1,
        ])->json('data');

        $this->patchJson("/api/v1/machine-plans/{$plan['id']}/status", ['status' => 2])->assertStatus(200);

        $this->patchJson("/api/v1/machine-plans/{$plan['id']}/status", ['status' => 1])
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.status.0',
                "A machine plan's status can only move forward (queued -> running -> done)."
            );
    }
}

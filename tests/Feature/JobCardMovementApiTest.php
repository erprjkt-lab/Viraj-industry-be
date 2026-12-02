<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardMovementApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Location $location;
    protected Employee $operator;
    protected Shift $shift;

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

        $this->operator = Employee::create([
            'name' => 'Operator',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        $this->shift = Shift::create([
            'shift_name' => 'Day ' . Str::random(6),
            'shift_start' => '09:00:00',
            'shift_end' => '18:00:00',
            'lunch_start' => '13:00:00',
            'lunch_end' => '13:30:00',
        ]);
    }

    protected function createProcess(string $label): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => $label . ' ' . Str::random(8),
        ])->json('data.id');
    }

    protected function createJobCardWithRoute(array $processIds): array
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
            'steps' => collect($processIds)->map(fn ($id) => ['process_id' => $id])->all(),
        ])->assertStatus(201);

        $jobCard = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');

        // logging at the route's first step requires a material issue to exist first
        $rm = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Component',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        app(StockService::class)->stockIn([
            'item_id' => $rm->id,
            'location_id' => $this->location->id,
            'qty' => 100,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => 10],
            ],
        ])->assertStatus(201);

        return $jobCard;
    }

    // Movements are capped at (ok_qty logged at from_process) - (qty already moved
    // out of from_process), so tests that move qty must first log that qty as OK
    // at the from_process, same as production would.
    protected function logOkQtyAtProcess(int $jobCardId, int $processId, float $okQty): void
    {
        $this->postJson("/api/v1/job-cards/{$jobCardId}/process-logs", [
            'process_id' => $processId,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => $okQty,
        ])->assertStatus(201);
    }

    public function test_movement_updates_job_card_current_process(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        $this->logOkQtyAtProcess($jobCard['id'], $cutting, 8);

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 8,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.from_process_id', $cutting)
            ->assertJsonPath('data.to_process_id', $machining)
            ->assertJsonPath('data.moved_qty', '8.000');

        $this->assertDatabaseHas('job_cards', ['id' => $jobCard['id'], 'current_process_id' => $machining]);
    }

    public function test_movement_is_rejected_once_job_card_is_closed(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        JobCard::whereKey($jobCard['id'])->update(['status' => JobCard::STATUS_CLOSED]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 8,
        ])->assertStatus(422)
            ->assertJsonPath('errors.job_card_id.0', 'This job card is completed/closed and can no longer be moved.');
    }

    public function test_movement_rejects_qty_exceeding_available_balance_at_process(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        $this->logOkQtyAtProcess($jobCard['id'], $cutting, 8);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 9,
        ])->assertStatus(422)
            ->assertJsonPath('errors.moved_qty.0', 'Moved quantity exceeds the available regular balance at this process (8).');
    }

    public function test_movement_balance_is_reduced_by_prior_movements_out_of_the_same_process(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        $this->logOkQtyAtProcess($jobCard['id'], $cutting, 10);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 6,
        ])->assertStatus(201);

        // only 4 left (10 logged - 6 already moved)
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('errors.moved_qty.0', 'Moved quantity exceeds the available regular balance at this process (4).');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 4,
        ])->assertStatus(201);
    }

    public function test_movement_can_be_accepted_in_multiple_partial_transactions(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        $this->logOkQtyAtProcess($jobCard['id'], $cutting, 10);

        $movement = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 10,
        ])->json('data');

        // day 1: accept 4 of the 10
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", [
            'accepted_qty' => 4,
        ])->assertStatus(201)
            ->assertJsonPath('data.accepted_qty', '4.000');

        // day 2: accept another 4 against the same movement — previously blocked, now allowed
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", [
            'accepted_qty' => 4,
        ])->assertStatus(201)
            ->assertJsonPath('data.accepted_qty', '4.000');

        // day 3: only 2 left in the pooled balance (10 moved - 4 - 4 accepted)
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", [
            'accepted_qty' => 2,
        ])->assertStatus(201)
            ->assertJsonPath('data.accepted_qty', '2.000');

        // pool is now exhausted
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", [
            'accepted_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.accepted_qty.0',
                'Accepted + short quantity exceeds the outstanding regular moved balance (0) between these processes.'
            );

        $this->assertEquals(3, \App\Models\JobCardAcceptance::where('movement_id', $movement['id'])->count());
    }

    public function test_acceptance_rejects_qty_exceeding_moved_balance(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        $this->logOkQtyAtProcess($jobCard['id'], $cutting, 10);

        $movement = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 10,
        ])->json('data');

        $this->postJson("/api/v1/movements/{$movement['id']}/accept", [
            'accepted_qty' => 5,
            'short_qty' => 6,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.accepted_qty.0',
                'Accepted + short quantity exceeds the outstanding regular moved balance (10) between these processes.'
            );
    }

    public function test_acceptance_pools_across_multiple_movements_between_the_same_process_pair(): void
    {
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute([$cutting, $machining]);

        $this->logOkQtyAtProcess($jobCard['id'], $cutting, 10);

        $movement1 = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 6,
        ])->json('data');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $machining,
            'moved_qty' => 4,
        ])->assertStatus(201);

        // pool for the (cutting -> machining) pair is now 6 + 4 = 10, even though
        // this accept call only references movement1
        $this->postJson("/api/v1/movements/{$movement1['id']}/accept", [
            'accepted_qty' => 10,
        ])->assertStatus(201)
            ->assertJsonPath('data.accepted_qty', '10.000');
    }
}

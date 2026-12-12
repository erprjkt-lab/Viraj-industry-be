<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\Process;
use App\Models\Shift;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FurnaceLogPouringStatusTest extends TestCase
{
    use DatabaseTransactions;

    protected Employee $operator;

    protected int $shiftId;

    protected int $locationId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        Sanctum::actingAs($this->operator, ['*']);

        $this->shiftId = Shift::create([
            'shift_name' => 'Day ' . Str::random(6),
            'shift_start' => '09:00:00',
            'shift_end' => '18:00:00',
            'lunch_start' => '13:00:00',
            'lunch_end' => '13:30:00',
        ])->id;

        $this->locationId = Location::create(['code' => 'WH-' . Str::random(6), 'name' => 'Store', 'is_active' => true])->id;
    }

    protected function jobCard(array $processIds, float $orderedQty): array
    {
        $fg = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Casting',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/items/{$fg->id}/process-route", [
            'steps' => collect($processIds)->map(fn ($id) => ['process_id' => $id])->all(),
        ])->assertStatus(201);

        return $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $fg->id,
            'ordered_qty' => $orderedQty,
            'output_location_id' => $this->locationId,
        ])->assertStatus(201)->json('data');
    }

    protected function log(array $jobCard, int $processId, float $ok, float $rejected = 0): void
    {
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $processId,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shiftId,
            'ok_qty' => $ok,
            'rejected_qty' => $rejected,
        ])->assertStatus(201);
    }

    public function test_pending_at_pouring_uses_accepted_qty_or_ordered_qty_when_pouring_is_first(): void
    {
        $pouring = Process::firstOrCreate(['process_name' => 'Pouring'])->id;
        $melting = Process::create(['process_name' => 'Melting ' . Str::random(8)])->id;

        // Melting -> Pouring: 10 moved, 8 accepted, 3 ok + 1 rejected poured.
        $jobCard = $this->jobCard([$melting, $pouring], 10);
        $this->log($jobCard, $melting, 10);
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $melting,
            'to_process_id' => $pouring,
            'moved_qty' => 10,
        ])->assertStatus(201);
        $movement = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data.0');
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", ['accepted_qty' => 8])->assertStatus(201);
        $this->log($jobCard, $pouring, 3, 1);

        $this->getJson("/api/v1/furnace-logs/pouring-status?item_id={$jobCard['item_id']}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.job_card_id', $jobCard['id'])
            ->assertJsonPath('data.0.total_qty', 8.0)
            ->assertJsonPath('data.0.poured_qty', 4.0)
            ->assertJsonPath('data.0.pending_qty', 4.0);

        // Pouring first: total is the ordered qty.
        $firstStep = $this->jobCard([$pouring, $melting], 10);
        $this->log($firstStep, $pouring, 4);

        $this->getJson("/api/v1/furnace-logs/pouring-status?item_id={$firstStep['item_id']}")
            ->assertJsonPath('data.0.total_qty', 10.0)
            ->assertJsonPath('data.0.poured_qty', 4.0)
            ->assertJsonPath('data.0.pending_qty', 6.0);

        // Fully poured: no longer listed.
        $this->log($firstStep, $pouring, 6);
        $this->getJson("/api/v1/furnace-logs/pouring-status?item_id={$firstStep['item_id']}")
            ->assertJsonCount(0, 'data');
    }
}

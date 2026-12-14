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

class JobCardQtyRevisionFloorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_qty_cannot_drop_below_done_plus_in_progress(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        Sanctum::actingAs($operator, ['*']);
        $shiftId = Shift::create([
            'shift_name' => 'Day ' . Str::random(6),
            'shift_start' => '09:00:00',
            'shift_end' => '18:00:00',
            'lunch_start' => '13:00:00',
            'lunch_end' => '13:30:00',
        ])->id;

        $cutting = Process::create(['process_name' => 'Cutting ' . Str::random(8)])->id;
        $machining = Process::create(['process_name' => 'Machining ' . Str::random(8)])->id;
        $fg = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Casting',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
        $this->postJson("/api/v1/items/{$fg->id}/process-route", [
            'steps' => [['process_id' => $cutting], ['process_id' => $machining]],
        ])->assertStatus(201);
        $id = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $fg->id,
            'ordered_qty' => 100,
            'output_location_id' => Location::create(['code' => 'WH-' . Str::random(6), 'name' => 'Store', 'is_active' => true])->id,
        ])->assertStatus(201)->json('data.id');

        $log = fn (int $processId, float $qty) => $this->postJson("/api/v1/job-cards/{$id}/process-logs", [
            'process_id' => $processId,
            'performed_by_type' => 1,
            'processor_employee_id' => $operator->id,
            'operator_id' => $operator->id,
            'shift_id' => $shiftId,
            'ok_qty' => $qty,
            'rejected_qty' => 0,
        ])->assertStatus(201);
        $toStore = fn (float $qty) => $this->postJson("/api/v1/job-cards/{$id}/movements", [
            'from_process_id' => $machining,
            'moved_qty' => $qty,
        ])->assertStatus(201);

        // 50 started: 40 finished into store, 10 still in progress.
        $log($cutting, 50);
        $this->postJson("/api/v1/job-cards/{$id}/movements", ['from_process_id' => $cutting, 'to_process_id' => $machining, 'moved_qty' => 50])->assertStatus(201);
        $movement = $this->getJson("/api/v1/job-cards/{$id}/movements")->json('data.0');
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", ['accepted_qty' => 50])->assertStatus(201);
        $log($machining, 40);
        $toStore(40);

        $this->postJson("/api/v1/job-cards/{$id}/qty-revisions", ['new_qty' => 45, 'reason' => 'need only 50'])
            ->assertStatus(422)
            ->assertJsonPath('errors.new_qty.0', 'Quantity must be at least 50: 40 already done and 10 in progress.');

        $this->postJson("/api/v1/job-cards/{$id}/qty-revisions", ['new_qty' => 50, 'reason' => 'need only 50'])->assertStatus(201);
        $this->getJson("/api/v1/job-cards/{$id}")->assertJsonPath('data.status', 1);

        // The last 10 finish: the job card completes at the new qty.
        $log($machining, 10);
        $toStore(10);
        $this->getJson("/api/v1/job-cards/{$id}")->assertJsonPath('data.status', 3);
    }
}

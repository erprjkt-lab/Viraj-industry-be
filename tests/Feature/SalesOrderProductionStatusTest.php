<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\Process;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesOrderProductionStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pending_is_ordered_minus_finished_qty_of_linked_job_cards(): void
    {
        Sanctum::actingAs(Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]), ['*']);

        $party = PartyMaster::create(['party_code' => 'C-' . Str::random(6), 'party_name' => 'Customer', 'role' => 'customer', 'status' => 1]);
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Casting',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => Process::create(['process_name' => 'Machining ' . Str::random(8)])->id]],
        ])->assertStatus(201);
        $locationId = Location::create(['code' => 'WH-' . Str::random(6), 'name' => 'Store', 'is_active' => true])->id;

        $order = SalesOrder::create([
            'order_number' => 'SO-' . Str::random(8),
            'party_id' => $party->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrder::STATUS_CONFIRMED,
        ]);
        $line = SalesOrderItem::create(['sales_order_id' => $order->id, 'item_id' => $item->id, 'qty' => 200]);
        $untouched = SalesOrderItem::create(['sales_order_id' => $order->id, 'item_id' => $item->id, 'qty' => 40]);

        // Two job cards for the 200 line: 30 + 20 finished on one, nothing yet on the other.
        $jobCardIds = collect([100, 100])->map(fn ($qty) => $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'sales_order_line_id' => $line->id,
            'ordered_qty' => $qty,
            'output_location_id' => $locationId,
        ])->assertStatus(201)->json('data.id'));
        foreach ([30, 20] as $qty) {
            DB::table('production_receipts')->insert([
                'job_card_id' => $jobCardIds[0],
                'process_log_id' => null,
                'item_id' => $item->id,
                'store_location_id' => $locationId,
                'received_qty' => $qty,
                'received_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $rows = collect($this->getJson("/api/v1/sales-order-items/production-status?sales_order_id={$order->id}")
            ->assertStatus(200)->json('data'))->keyBy('id');

        $this->assertSame('Customer', $rows[$line->id]['party_name']);
        $this->assertSame('Casting', $rows[$line->id]['item_name']);
        $this->assertEquals(50, $rows[$line->id]['produced_qty']);
        $this->assertEquals(150, $rows[$line->id]['pending_qty']);
        $this->assertEquals(200, $rows[$line->id]['job_card_qty']);
        $this->assertEquals(0, $rows[$line->id]['not_started_qty']);
        $this->assertEquals(40, $rows[$untouched->id]['not_started_qty']);
        $this->assertEquals(0, $rows[$untouched->id]['produced_qty']);
        $this->assertEquals(40, $rows[$untouched->id]['pending_qty']);

        // For a new job card: both cards are open, so the line is fully covered.
        $remaining = fn () => collect($this->getJson("/api/v1/sales-order-items?sales_order_id={$order->id}&with_job_card_qty=1")
            ->assertStatus(200)->json('data'))->keyBy('id')->map(fn ($row) => $row['remaining_qty']);
        $this->assertEquals(0, $remaining()[$line->id]);
        $this->assertEquals(40, $remaining()[$untouched->id]);

        // Once the first is completed only its 50 good pieces count: 200 - 50 - 100.
        JobCard::whereKey($jobCardIds[0])->update(['status' => JobCard::STATUS_COMPLETED]);
        $this->assertEquals(50, $remaining()[$line->id]);

        // A deleted card covers nothing.
        JobCard::whereKey($jobCardIds[1])->delete();
        $this->assertEquals(150, $remaining()[$line->id]);

        // The plain list is unchanged.
        $this->assertArrayNotHasKey('pending_qty', $this->getJson("/api/v1/sales-order-items?sales_order_id={$order->id}")->json('data.0'));
    }
}

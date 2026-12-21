<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardQtyRevisionApiTest extends TestCase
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

    protected function createJobCard(): array
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $process = $this->postJson('/api/v1/processes', [
            'process_name' => 'Packing ' . Str::random(8),
        ])->json('data.id');

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $process]],
        ])->assertStatus(201);

        return $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');
    }

    public function test_qty_revision_updates_job_card_and_records_audit_trail(): void
    {
        $jobCard = $this->createJobCard();

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 15,
            'reason' => 'Customer increased order size',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.old_qty', '10.000')
            ->assertJsonPath('data.new_qty', '15.000')
            ->assertJsonPath('data.reason', 'Customer increased order size');

        $this->assertDatabaseHas('job_cards', ['id' => $jobCard['id'], 'ordered_qty' => 15]);

        $list = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions")->json('data');
        $this->assertCount(1, $list);
    }

    public function test_qty_revision_is_rejected_once_job_card_is_closed(): void
    {
        $jobCard = $this->createJobCard();

        JobCard::whereKey($jobCard['id'])->update(['status' => JobCard::STATUS_CLOSED]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 20,
            'reason' => 'Should be blocked',
        ])->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A completed/closed job card\'s ordered quantity can no longer be revised.');
    }

    public function test_qty_revision_requires_a_reason(): void
    {
        $jobCard = $this->createJobCard();

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 20,
        ])->assertStatus(422)
            ->assertJsonPath('errors.reason.0', 'The reason field is required.');
    }

    protected function salesOrderLine(int $itemId, float $qty = 100, string $status = SalesOrder::STATUS_CONFIRMED): SalesOrderItem
    {
        $party = PartyMaster::create([
            'party_code' => 'C-' . Str::random(6),
            'party_name' => 'Customer ' . Str::random(4),
            'role' => 'customer',
            'status' => 1,
        ]);

        $order = SalesOrder::create([
            'order_number' => 'SO-' . Str::random(8),
            'party_id' => $party->id,
            'order_date' => now()->toDateString(),
            'status' => $status,
        ]);

        return SalesOrderItem::create(['sales_order_id' => $order->id, 'item_id' => $itemId, 'qty' => $qty]);
    }

    public function test_revision_links_a_sales_order_and_takes_its_customer(): void
    {
        $jobCard = $this->createJobCard();
        $line = $this->salesOrderLine($jobCard['item_id']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $line->id,
            'reason' => 'Was not tagged at creation',
        ])->assertStatus(201)
            ->assertJsonPath('data.sales_order_changed', true)
            ->assertJsonPath('data.old_sales_order_line_id', null)
            ->assertJsonPath('data.new_sales_order_line_id', $line->id)
            ->assertJsonPath('data.new_sales_order_number', $line->salesOrder->order_number)
            ->assertJsonPath('data.warning', null);

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard['id'],
            'sales_order_line_id' => $line->id,
            'party_id' => $line->salesOrder->party_id,
            'ordered_qty' => 10,
        ]);

        $this->getJson("/api/v1/job-cards/{$jobCard['id']}")
            ->assertJsonPath('data.sales_order_number', $line->salesOrder->order_number);
    }

    public function test_undo_restores_the_previous_sales_order_and_customer(): void
    {
        $jobCard = $this->createJobCard();
        $first = $this->salesOrderLine($jobCard['item_id']);
        $second = $this->salesOrderLine($jobCard['item_id']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $first->id,
            'reason' => 'Link first order',
        ])->assertStatus(201);

        $revisionId = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 12,
            'sales_order_line_id' => $second->id,
            'reason' => 'Wrong order picked',
        ])->assertStatus(201)->json('data.id');

        $this->deleteJson("/api/v1/qty-revisions/{$revisionId}")->assertStatus(200);

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard['id'],
            'ordered_qty' => 10,
            'sales_order_line_id' => $first->id,
            'party_id' => $first->salesOrder->party_id,
        ]);
    }

    public function test_undoing_a_qty_only_revision_keeps_the_sales_order(): void
    {
        $jobCard = $this->createJobCard();
        $line = $this->salesOrderLine($jobCard['item_id']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $line->id,
            'reason' => 'Link order',
        ])->assertStatus(201);

        $revisionId = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 14,
            'reason' => 'More needed',
        ])->assertStatus(201)
            ->assertJsonPath('data.sales_order_changed', false)
            ->json('data.id');

        $this->deleteJson("/api/v1/qty-revisions/{$revisionId}")->assertStatus(200);

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard['id'],
            'ordered_qty' => 10,
            'sales_order_line_id' => $line->id,
        ]);
    }

    public function test_revision_can_remove_the_sales_order_link(): void
    {
        $jobCard = $this->createJobCard();
        $line = $this->salesOrderLine($jobCard['item_id']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $line->id,
            'reason' => 'Link order',
        ])->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => null,
            'reason' => 'Not for this order',
        ])->assertStatus(201);

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard['id'],
            'sales_order_line_id' => null,
            'party_id' => $line->salesOrder->party_id,
        ]);
    }

    public function test_revision_with_no_change_is_rejected(): void
    {
        $jobCard = $this->createJobCard();

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'reason' => 'Nothing changed',
        ])->assertStatus(422)
            ->assertJsonPath('errors.new_qty.0', 'Change the quantity or the sales order.');
    }

    public function test_sales_order_line_must_match_item_and_be_confirmed(): void
    {
        $jobCard = $this->createJobCard();
        $otherItem = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Other Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $this->salesOrderLine($otherItem->id)->id,
            'reason' => 'Wrong item',
        ])->assertStatus(422)
            ->assertJsonPath('errors.sales_order_line_id.0', 'The selected sales order line is for a different item.');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $this->salesOrderLine($jobCard['item_id'], 100, SalesOrder::STATUS_DRAFT)->id,
            'reason' => 'Draft order',
        ])->assertStatus(422)
            ->assertJsonPath('errors.sales_order_line_id.0', 'Only a confirmed sales order can be linked.');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => 999999999,
            'reason' => 'Missing line',
        ])->assertStatus(422)
            ->assertJsonPath('errors.sales_order_line_id.0', 'The selected sales order line was not found.');
    }

    public function test_more_on_job_cards_than_ordered_warns_but_saves(): void
    {
        $jobCard = $this->createJobCard();
        $line = $this->salesOrderLine($jobCard['item_id'], 8);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 10,
            'sales_order_line_id' => $line->id,
            'reason' => 'Extra for scrap allowance',
        ])->assertStatus(201)
            ->assertJsonPath(
                'data.warning',
                "Job cards on {$line->salesOrder->order_number} now total 10, more than its ordered 8."
            );

        $this->assertDatabaseHas('job_cards', ['id' => $jobCard['id'], 'sales_order_line_id' => $line->id]);
    }
}

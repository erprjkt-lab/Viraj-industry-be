<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\RejectionReason;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RejectionReviewApiTest extends TestCase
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

    protected function createItem(int $type, array $overrides = []): ItemMaster
    {
        return ItemMaster::create(array_merge([
            'item_type' => $type,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $overrides));
    }

    protected function createProcess(string $label): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => $label . ' ' . Str::random(8),
        ])->json('data.id');
    }

    protected function createJobCardWithRouteAndMaterial(ItemMaster $fg, ItemMaster $rm, array $processIds, float $orderedQty = 10): array
    {
        $this->postJson("/api/v1/items/{$fg->id}/process-route", [
            'steps' => collect($processIds)->map(fn ($id) => ['process_id' => $id])->all(),
        ])->assertStatus(201);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => 1,
            'status' => 1,
        ]);

        $jobCard = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $fg->id,
            'ordered_qty' => $orderedQty,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');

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

    protected function logPayload(int $processId, Employee $operator, array $overrides = []): array
    {
        return array_merge([
            'process_id' => $processId,
            'performed_by_type' => 1,
            'processor_employee_id' => $operator->id,
            'operator_id' => $operator->id,
            'shift_id' => 1,
        ], $overrides);
    }

    protected function createReason(int $type): int
    {
        return RejectionReason::create([
            'type' => $type,
            'reason' => 'Test Reason ' . Str::random(6),
        ])->id;
    }

    protected function createShift(): int
    {
        return \App\Models\Shift::create([
            'shift_name' => 'Day ' . Str::random(6),
            'shift_start' => '09:00:00',
            'shift_end' => '18:00:00',
            'lunch_start' => '13:00:00',
            'lunch_end' => '13:30:00',
        ])->id;
    }

    public function test_pending_rejections_list_shows_it_then_disappears_once_fully_reviewed(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 8,
            'rejected_qty' => 2,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');

        $pendingIds = collect($this->getJson('/api/v1/rejections/pending')->json('data'))->pluck('id');
        $this->assertContains($rejection['id'], $pendingIds);

        $machine = $this->createItem(ItemMaster::TYPE_MACHINE);
        $reason = $this->createReason(RejectionReason::TYPE_REJECT);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 2,
            'decision' => 1,
            'reason_id' => $reason,
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(201)->json('data');

        // Submitted but not yet approved — still awaiting a decision, so it must
        // stay on the pending-rejections queue.
        $pendingIdsStillSubmitted = collect($this->getJson('/api/v1/rejections/pending')->json('data'))->pluck('id');
        $this->assertContains($rejection['id'], $pendingIdsStillSubmitted);

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $pendingIdsAfter = collect($this->getJson('/api/v1/rejections/pending')->json('data'))->pluck('id');
        $this->assertNotContains($rejection['id'], $pendingIdsAfter);
    }

    public function test_rework_review_allows_current_or_earlier_process_but_not_a_later_one(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $machining = $this->createProcess('Machining');
        $inspection = $this->createProcess('Inspection');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $machining, $inspection]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);

        // Reject at Machining (the middle step)
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 7,
            'rejected_qty' => 3,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals($machining, $rejection['process_id']);
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        // Rework back to an EARLIER step (Cutting) — allowed
        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(201)
            ->assertJsonPath('data.rework_process_id', $cutting)
            ->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1);

        // Rework at the SAME step (Machining) — allowed
        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $machining,
        ])->assertStatus(201);

        // Rework at a LATER step (Inspection) — rejected
        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $inspection,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.rework_process_id.0',
                'Rework can only be sent to the rejection\'s own process or an earlier step in the route, not a later one.'
            );
    }

    public function test_reject_inhouse_requires_a_valid_machine(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 9,
            'rejected_qty' => 1,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reason = $this->createReason(RejectionReason::TYPE_REJECT);

        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 1,
            'reason_id' => $reason,
            'origin_type' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.machine_id.0', 'machine_id is required when origin_type is Inhouse.');

        $nonMachineItem = $this->createItem(ItemMaster::TYPE_RM);

        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 1,
            'reason_id' => $reason,
            'origin_type' => 1,
            'machine_id' => $nonMachineItem->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.machine_id.0', 'The selected machine_id is not a valid machine.');
    }

    public function test_reject_outsource_with_explicit_challan_item_derives_vendor(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        // Create the challan (unrelated outsourcing at the same process) BEFORE logging,
        // since logging the full ordered_qty at this process would otherwise leave no
        // balance available for a challan request.
        $vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Test Vendor',
            'role' => 'vendor',
            'status' => 1,
        ]);

        $challanRequest = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $cutting,
            'requested_qty' => 5,
        ])->assertStatus(201)->json('data');

        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $vendor->id,
            'items' => [
                ['challan_request_id' => $challanRequest['id'], 'dispatched_qty' => 5, 'rate' => 10],
            ],
        ])->assertStatus(201)->json('data');
        $challanItemId = $challan['items'][0]['id'];

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 4,
            'rejected_qty' => 1,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reason = $this->createReason(RejectionReason::TYPE_REJECT);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 1,
            'reason_id' => $reason,
            'origin_type' => 2,
            'challan_item_id' => $challanItemId,
        ])->assertStatus(201)
            ->assertJsonPath('data.challan_item_id', $challanItemId)
            ->assertJsonPath('data.vendor_id', $vendor->id)
            ->json('data');

        $this->assertEquals(2, $review['origin_type']);
    }

    public function test_reject_outsource_autofills_vendor_and_challan_from_the_outsourced_process_log(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Test Vendor',
            'role' => 'vendor',
            'status' => 1,
        ]);

        $challanRequest = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $cutting,
            'requested_qty' => 5,
        ])->json('data');

        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $vendor->id,
            'items' => [
                ['challan_request_id' => $challanRequest['id'], 'dispatched_qty' => 5, 'rate' => 10],
            ],
        ])->json('data');
        $challanItemId = $challan['items'][0]['id'];

        // Receive it back as an OUTSOURCED log with some qty rejected
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $cutting,
            'performed_by_type' => 2,
            'processor_party_id' => $vendor->id,
            'inbound_challan_item_id' => $challanItemId,
            'ok_qty' => 3,
            'rejected_qty' => 2,
        ])->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals('2.000', $rejection['rejected_qty']);
        $reason = $this->createReason(RejectionReason::TYPE_REJECT);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 2,
            'decision' => 1,
            'reason_id' => $reason,
            'origin_type' => 2,
            // no challan_item_id supplied — should auto-derive from the outsourced process log
        ])->assertStatus(201)
            ->assertJsonPath('data.challan_item_id', $challanItemId)
            ->assertJsonPath('data.vendor_id', $vendor->id)
            ->json('data');

        $this->assertNotNull($review['id']);
    }

    public function test_review_rejects_qty_exceeding_pending_and_allows_partial_splits(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'rejected_qty' => 5,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);
        $rejectReason = $this->createReason(RejectionReason::TYPE_REJECT);

        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 100,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(422)
            ->assertJsonPath('errors.reviewed_qty.0', 'Reviewed quantity exceeds the pending quantity (5).');

        // Split: 3 rework, 2 scrap
        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 3,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(201);

        $stillPending = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals('2.000', $stillPending['pending_qty']);
        $this->assertEquals(0, $stillPending['review_status']); // still PENDING, 2 left

        $machine = $this->createItem(ItemMaster::TYPE_MACHINE);
        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 2,
            'decision' => 1,
            'reason_id' => $rejectReason,
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(201);

        // Both splits submitted (qty fully covered) but neither approved yet —
        // review_status must stay PENDING until the reviews are actually decided.
        $fullySubmitted = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals('0.000', $fullySubmitted['pending_qty']);
        $this->assertEquals(0, $fullySubmitted['review_status']); // still PENDING, awaiting approval

        $reviews = $this->getJson("/api/v1/rejections/{$rejection['id']}/reviews")->json('data');
        $this->assertCount(2, $reviews);

        foreach ($reviews as $review) {
            $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);
        }

        $fullyReviewed = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals(1, $fullyReviewed['review_status']); // REVIEWED once approved
    }

    public function test_approve_rejects_an_already_approved_review(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 9,
            'rejected_qty' => 1,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reason = $this->createReason(RejectionReason::TYPE_REWORK);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 2,
            'reason_id' => $reason,
            'rework_process_id' => $cutting,
        ])->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a submitted rejection review can be approved.');
    }

    public function test_approving_a_rework_review_auto_creates_a_tagged_movement_and_the_redo_log_can_reference_it(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('CNC1');
        $machining = $this->createProcess('VMC1');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $machining]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);

        // VMC1: 5 ok, 5 rejected
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'rejected_qty' => 5,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        // Rework the 5 rejected qty back to CNC1
        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 5,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(201)->json('data');

        // No movement exists yet — only approval triggers it
        $movementsBefore = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data');
        $this->assertCount(0, $movementsBefore);

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $movements = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data');
        $this->assertCount(1, $movements);
        $this->assertEquals($machining, $movements[0]['from_process_id']);
        $this->assertEquals($cutting, $movements[0]['to_process_id']);
        $this->assertEquals('5.000', $movements[0]['moved_qty']);
        $this->assertEquals($review['id'], $movements[0]['rejection_review_id']);
        $this->assertTrue($movements[0]['is_rework']);

        $this->postJson("/api/v1/movements/{$movements[0]['id']}/accept", ['accepted_qty' => 5])
            ->assertStatus(201);

        // Redo log at CNC1 tagged against the rework review — this would otherwise
        // trip the normal "can't exceed ordered_qty at this step" ceiling, since
        // CNC1 already logged its full 10/10 on the first pass.
        $redoLog = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(201)
            ->assertJsonPath('data.inbound_rework_review_id', $review['id'])
            ->assertJsonPath('data.is_rework', true)
            ->json('data');

        $this->assertNotNull($redoLog['id']);

        // Over-claiming beyond the review's reviewed_qty is rejected
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 1,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(422)
            ->assertJsonPath('errors.inbound_rework_review_id.0', 'Logged quantity exceeds the outstanding balance on this rework review (0).');
    }

    public function test_rework_outsource_request_is_capped_at_accepted_rework_qty_so_the_vendor_return_can_be_logged(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('CNC1');
        $machining = $this->createProcess('VMC1');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $machining]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'rejected_qty' => 5,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 5,
            'decision' => 2,
            'reason_id' => $this->createReason(RejectionReason::TYPE_REWORK),
            'rework_process_id' => $cutting,
        ])->assertStatus(201)->json('data');
        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        // Send-back not accepted yet: nothing in the rework pool at CNC1.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $cutting,
            'requested_qty' => 5,
            'is_rework' => true,
        ])->assertStatus(422)
            ->assertJsonPath('errors.requested_qty.0', 'Requested quantity exceeds the pending rework balance at this process (0).');

        $movement = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data.0');
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", ['accepted_qty' => 5])->assertStatus(201);

        $challanRequest = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $cutting,
            'requested_qty' => 5,
            'is_rework' => true,
        ])->assertStatus(201)->json('data');

        $vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Test Vendor',
            'role' => 'vendor',
            'status' => 1,
        ]);
        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $vendor->id,
            'items' => [
                ['challan_request_id' => $challanRequest['id'], 'dispatched_qty' => 5, 'rate' => 10],
            ],
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $cutting,
            'performed_by_type' => 2,
            'processor_party_id' => $vendor->id,
            'inbound_challan_item_id' => $challan['items'][0]['id'],
            'is_rework' => true,
            'ok_qty' => 5,
        ])->assertStatus(201)->assertJsonPath('data.is_rework', true);
    }

    public function test_redo_log_rejects_a_rework_review_that_is_not_yet_approved(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 9,
            'rejected_qty' => 1,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(201)->json('data');

        // Not approved yet — no movement exists, and the redo log must be rejected
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 1,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(422)
            ->assertJsonPath('errors.inbound_rework_review_id.0', 'This review is not an approved Rework decision.');
    }

    public function test_rework_review_can_be_cited_at_later_steps_as_classification_only(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('CNC1');
        $machining = $this->createProcess('VMC1');
        $inspection = $this->createProcess('Final Inspection');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $machining, $inspection]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);

        // Reject only part of the batch at Inspection (3 ok, 2 rejected) rather than
        // the full 10 — deliberately leaves headroom at this step for the reworked 2
        // to pass through it again later without tripping its own ordered_qty ceiling
        // (the step where a rejection originates is otherwise the most likely to
        // already be "full" by the time the redone qty comes back around to it).
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($inspection, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 3,
            'rejected_qty' => 2,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        // Rework the 2 rejected back to VMC1 (not the route's first step, so the
        // redo itself doesn't trip the unrelated first-step material-issue check).
        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 2,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $machining,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $movement = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data.0');
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", ['accepted_qty' => 2])->assertStatus(201);

        // Redo at VMC1 (the actual rework point — balance-tracked against reviewed_qty,
        // bypasses the ordinary step ceiling even though VMC1 is already at 10/10).
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 2,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(201);

        // Inspection second pass (the redone 2) — citing the same review as pure
        // classification; goes through the ordinary step ceiling (5 logged so far + 2 = 7 <= 10).
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($inspection, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 2,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(201)
            ->assertJsonPath('data.is_rework', true);

        // Entry-type summary: rework total = VMC1 redo (2) + Inspection 2nd pass (2) = 4;
        // regular = CNC1 (10) + VMC1 first pass (10) + Inspection first pass (3+2=5) = 25.
        $summary = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/process-logs")->json('meta.entry_type_summary');
        $this->assertEquals(4, (float) $summary['rework']);
        $this->assertEquals(25, (float) $summary['regular']);
    }

    public function test_rework_qty_can_move_out_of_its_own_rejection_process_again_after_redo(): void
    {
        // Reproduces a reported production bug: Inspection rejects qty, rework is
        // sent to an earlier process (Mixing), and the redone qty flows forward
        // again through Inspection a second time. The auto-generated reversal
        // movement created on review approval (Inspection -> Mixing, tagged with
        // rejection_review_id) must not be counted as "already moved out of
        // Inspection" — otherwise the redone qty gets stuck there forever, unable
        // to move on to the next step, even though it was validly re-logged OK.
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $mixing = $this->createProcess('Mixing');
        $inspection = $this->createProcess('Inspection');
        $packing = $this->createProcess('Packing');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$mixing, $inspection, $packing], 20);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($mixing, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $mixing,
            'to_process_id' => $inspection,
            'moved_qty' => 10,
        ])->assertStatus(201);
        $movement = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data.0');
        $this->postJson("/api/v1/movements/{$movement['id']}/accept", ['accepted_qty' => 10])->assertStatus(201);

        // Inspection: 5 ok, 5 rejected -> reworked back to Mixing.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($inspection, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'rejected_qty' => 5,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 5,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $mixing,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $reworkReturnMovement = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data'))
            ->firstWhere('rejection_review_id', $review['id']);
        $this->postJson("/api/v1/movements/{$reworkReturnMovement['id']}/accept", ['accepted_qty' => 5])->assertStatus(201);

        // Redo at Mixing (the exact rework step) — bypasses the ordinary ceiling.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($mixing, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $mixing,
            'to_process_id' => $inspection,
            'moved_qty' => 5,
            'is_rework' => true,
        ])->assertStatus(201);
        $reworkMixingToInspection = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data'))
            ->firstWhere(fn ($m) => $m['from_process_id'] === $mixing && $m['to_process_id'] === $inspection && $m['is_rework']);
        $this->postJson("/api/v1/movements/{$reworkMixingToInspection['id']}/accept", ['accepted_qty' => 5])->assertStatus(201);

        // Inspection, second pass of the redone 5 — classification only, this is
        // the qty flowing back through the SAME process that originally rejected it.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($inspection, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 5,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(201)->assertJsonPath('data.is_rework', true);

        // Before the fix, this failed with "exceeds the available rework balance at
        // this process (0)" because the Inspection -> Mixing reversal movement from
        // approval was wrongly counted as qty already moved out of Inspection.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $inspection,
            'to_process_id' => $packing,
            'moved_qty' => 5,
            'is_rework' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.moved_qty', '5.000');

        $summary = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/process-summary")->json('data');
        $inspectionRework = collect($summary['rework'])->firstWhere('process_id', $inspection);
        $this->assertEquals(0, (float) $inspectionRework['to_move']);
    }

    public function test_rework_review_cannot_be_cited_before_the_rework_step(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        // 4 steps so the "before the rework point" step (VMC1) isn't the route's
        // first step — logging there would otherwise trip the unrelated first-step
        // material-issue check instead of exercising the guard this test targets.
        $cutting = $this->createProcess('CNC1');
        $machining = $this->createProcess('VMC1');
        $machining2 = $this->createProcess('VMC2');
        $inspection = $this->createProcess('Final Inspection');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $machining, $machining2, $inspection]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);
        // VMC1 (the step this test later cites the review at) is deliberately left
        // unlogged — citing it fresh with ok_qty=1 stays well under ordered_qty, so
        // the normal step-ceiling check in assertQty() won't interfere; the only
        // thing meant to reject this log is the "before the rework point" guard.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining2, $operator, [
            'shift_id' => $shift, 'ok_qty' => 5, 'rejected_qty' => 5,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        // Rework back to VMC2 itself (current step) rather than VMC1, so VMC1 is "before" it.
        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 5,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $machining2,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        // Citing this review at VMC1 — a step BEFORE the rework point (VMC2) — must be rejected.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($machining, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 1,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(422)
            ->assertJsonPath('errors.inbound_rework_review_id.0', 'This rework review cannot be cited at a step before the rework point.');
    }

    public function test_approving_a_rework_review_is_blocked_once_the_job_card_is_closed(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 9,
            'rejected_qty' => 1,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(201)->json('data');

        \App\Models\JobCard::where('id', $jobCard['id'])->update(['status' => \App\Models\JobCard::STATUS_CLOSED]);

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.job_card_id.0', 'This job card is completed/closed and can no longer receive rework movements.');

        $movements = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data');
        $this->assertCount(0, $movements);
    }

    public function test_rework_qty_moving_forward_does_not_bleed_into_the_regular_bucket(): void
    {
        // Reproduces the reported bug: a job card has both a still-in-flight
        // regular batch and a reworked batch passing through the SAME from/to
        // process pair (Cutting -> Final Inspection). Accepting/moving the rework
        // batch must never shift the regular batch's own pending/available balance,
        // and vice versa.
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $inspection = $this->createProcess('Final Inspection');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $inspection], 10);

        // Cutting: all 10 ok, regular pass.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, ['shift_id' => $shift, 'ok_qty' => 10]))
            ->assertStatus(201);

        // Move 5 (regular) on to Final Inspection; leave 5 still sitting at Cutting.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $inspection,
            'moved_qty' => 5,
        ])->assertStatus(201);

        $regularMovement = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data.0');
        $this->postJson("/api/v1/movements/{$regularMovement['id']}/accept", ['accepted_qty' => 5])->assertStatus(201);

        // Final Inspection: of the 5 accepted, 3 ok, 2 rejected -> reworked back to Cutting.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($inspection, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 3,
            'rejected_qty' => 2,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 2,
            'decision' => 2,
            'reason_id' => $reworkReason,
            'rework_process_id' => $cutting,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $reworkReturnMovement = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data'))
            ->firstWhere('rejection_review_id', $review['id']);
        $this->postJson("/api/v1/movements/{$reworkReturnMovement['id']}/accept", ['accepted_qty' => 2])->assertStatus(201);

        // Redo at Cutting against the rework review.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 2,
            'inbound_rework_review_id' => $review['id'],
        ]))->assertStatus(201);

        // Now Cutting still has 5 REGULAR ok qty sitting unmoved (never touched above)
        // and 2 REWORK ok qty freshly logged. Move the rework 2 forward explicitly
        // tagged is_rework=true — this must NOT be allowed to draw from, or show up
        // against, the regular bucket.
        $reworkForwardMovement = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $inspection,
            'moved_qty' => 2,
            'is_rework' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.is_rework', true)
            ->json('data');

        // The regular bucket at Cutting must still show its original, untouched
        // 5 qty available to move — unaffected by the rework move above.
        $summary = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/process-summary")->json('data');
        $cuttingRegular = collect($summary['regular'])->firstWhere('process_id', $cutting);
        $cuttingRework = collect($summary['rework'])->firstWhere('process_id', $cutting);

        $this->assertEquals(5, (float) $cuttingRegular['to_move']);
        $this->assertEquals(0, (float) $cuttingRework['to_move']);

        // Accepting the rework forward movement must be capped by the rework
        // balance only (2), never pooled with the regular movement's balance.
        $this->postJson("/api/v1/movements/{$reworkForwardMovement['id']}/accept", ['accepted_qty' => 3])
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.accepted_qty.0',
                'Accepted + short quantity exceeds the outstanding rework moved balance (2) between these processes.'
            );

        $this->postJson("/api/v1/movements/{$reworkForwardMovement['id']}/accept", ['accepted_qty' => 2])
            ->assertStatus(201);

        // Now move the remaining 5 regular qty — must still be exactly 5 available,
        // not reduced by anything the rework bucket did at this same process pair.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $cutting,
            'to_process_id' => $inspection,
            'moved_qty' => 5,
        ])->assertStatus(201)
            ->assertJsonPath('data.is_rework', false);
    }

    public function test_reason_id_is_required_and_must_match_the_decisions_type(): void
    {
        $operator = Employee::create([
            'name' => 'Op',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $shift = $this->createShift();
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, $operator, [
            'shift_id' => $shift,
            'ok_qty' => 9,
            'rejected_qty' => 1,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $reworkReason = $this->createReason(RejectionReason::TYPE_REWORK);
        $machine = $this->createItem(ItemMaster::TYPE_MACHINE);

        // reason_id missing entirely
        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 1,
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.reason_id.0', 'The reason id field is required.');

        // reason_id present but tagged for the WRONG decision type (Rework reason on a Reject decision)
        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 1,
            'reason_id' => $reworkReason,
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.reason_id.0', 'The selected reason is not tagged for a Reject decision.');
    }
}

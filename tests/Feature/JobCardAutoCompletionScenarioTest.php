<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\RejectionReason;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Scenario coverage for the job-card auto-completion fix: a job card should
// complete only once every unit of ordered_qty is *settled* — received into
// store, or permanently written off via an approved Reject decision. Rework
// qty must not count until it actually comes back as a store receipt.
class JobCardAutoCompletionScenarioTest extends TestCase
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

    // Single-step route so "last step" and "rework target" are the same
    // process, matching the pattern the existing rework tests already use.
    protected function createJobCard(int $processId, float $orderedQty): array
    {
        $fg = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $rm = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Component',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/items/{$fg->id}/process-route", [
            'steps' => [['process_id' => $processId]],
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
            'qty' => 1000,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => $orderedQty],
            ],
        ])->assertStatus(201);

        return $jobCard;
    }

    protected function logAtProcess(int $jobCardId, int $processId, array $overrides = []): void
    {
        $this->postJson("/api/v1/job-cards/{$jobCardId}/process-logs", array_merge([
            'process_id' => $processId,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
        ], $overrides))->assertStatus(201);
    }

    protected function receiveIntoStore(int $jobCardId, int $processId, float $qty, bool $isRework = false): void
    {
        $this->postJson("/api/v1/job-cards/{$jobCardId}/movements", [
            'from_process_id' => $processId,
            'moved_qty' => $qty,
            'is_rework' => $isRework,
        ])->assertStatus(201);
    }

    protected function createReason(int $type): int
    {
        return RejectionReason::create([
            'type' => $type,
            'reason' => 'Test Reason ' . Str::random(6),
        ])->id;
    }

    protected function assertJobCardStatus(int $jobCardId, int $status): void
    {
        $this->assertDatabaseHas('job_cards', ['id' => $jobCardId, 'status' => $status]);
    }

    // Scenario 1: everything received into store in one go — completes immediately.
    public function test_full_receipt_with_no_rejections_completes_the_job_card(): void
    {
        $process = $this->createProcess('Final');
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 100]);
        $this->receiveIntoStore($jobCard['id'], $process, 100);

        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_COMPLETED);
    }

    // Scenario 2: 90 received, 10 rejected but NOT yet reviewed at all — must
    // stay in progress. Rejected qty with no decision is not "settled".
    public function test_pending_unreviewed_rejection_keeps_job_card_in_progress(): void
    {
        $process = $this->createProcess('Final');
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 90, 'rejected_qty' => 10]);
        $this->receiveIntoStore($jobCard['id'], $process, 90);

        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);
    }

    // Scenario 3 (the one asked about): 90 received, 10 rejected and reviewed
    // with decision = Reject, then approved — the 10 is now permanently
    // written off, so 90 + 10 = 100 settles the full ordered_qty and the job
    // card should auto-complete the moment the review is approved.
    public function test_approved_reject_decision_completes_the_job_card(): void
    {
        $process = $this->createProcess('Final');
        $machine = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_MACHINE,
            'item_code' => 'MC-' . Str::random(8),
            'item_name' => 'Test Machine',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 90, 'rejected_qty' => 10]);
        $this->receiveIntoStore($jobCard['id'], $process, 90);
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 10,
            'decision' => 1, // Reject
            'reason_id' => $this->createReason(RejectionReason::TYPE_REJECT),
            'origin_type' => 1, // Inhouse
            'machine_id' => $machine->id,
        ])->assertStatus(201)->json('data');

        // Still in progress — the review is only submitted, not yet approved.
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_COMPLETED);
    }

    // Scenario 4: same 90/10 split, but the rejected 10 is reviewed as Rework
    // instead of Reject. Approving the review must NOT complete the job card
    // — rework qty only counts once it actually comes back as a receipt.
    public function test_approved_rework_decision_does_not_complete_until_it_is_received_back(): void
    {
        $process = $this->createProcess('Final');
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 90, 'rejected_qty' => 10]);
        $this->receiveIntoStore($jobCard['id'], $process, 90);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 10,
            'decision' => 2, // Rework
            'reason_id' => $this->createReason(RejectionReason::TYPE_REWORK),
            'rework_process_id' => $process,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")->assertStatus(200);

        // Rework review approved but qty hasn't been reworked/received yet.
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);

        // Accept the auto-generated rework return movement before it can be redone.
        $reworkMovement = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/movements")->json('data'))
            ->firstWhere('rejection_review_id', $review['id']);
        $this->postJson("/api/v1/movements/{$reworkMovement['id']}/accept", ['accepted_qty' => 10])
            ->assertStatus(201);

        // Redo the 10 units and log them back in as rework OK qty.
        $this->logAtProcess($jobCard['id'], $process, [
            'ok_qty' => 10,
            'inbound_rework_review_id' => $review['id'],
        ]);

        // Logged but still not back in store yet.
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);

        // Now receive the reworked qty into store — this is what finally settles it.
        $this->receiveIntoStore($jobCard['id'], $process, 10, true);

        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_COMPLETED);
    }

    // Scenario 5: the rejected 10 is split — 5 reviewed+approved as Reject, 5
    // left pending. Only 95 of 100 is settled, so the job card must stay in
    // progress until the remaining 5 is also reviewed and approved.
    public function test_partially_reviewed_rejection_keeps_job_card_in_progress_until_fully_settled(): void
    {
        $process = $this->createProcess('Final');
        $machine = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_MACHINE,
            'item_code' => 'MC-' . Str::random(8),
            'item_name' => 'Test Machine',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 90, 'rejected_qty' => 10]);
        $this->receiveIntoStore($jobCard['id'], $process, 90);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');

        $review1 = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 5,
            'decision' => 1,
            'reason_id' => $this->createReason(RejectionReason::TYPE_REJECT),
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review1['id']}/approve")->assertStatus(200);

        // 90 + 5 = 95 of 100 — still short.
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);

        $review2 = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 5,
            'decision' => 1,
            'reason_id' => $this->createReason(RejectionReason::TYPE_REJECT),
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/rejection-reviews/{$review2['id']}/approve")->assertStatus(200);

        // 90 + 5 + 5 = 100 — now fully settled.
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_COMPLETED);
    }

    // Scenario 6: ordered_qty revised down to exactly what's already received
    // (90) — the qty-revision path should also complete via the shared check.
    public function test_qty_revision_down_to_received_amount_completes_the_job_card(): void
    {
        $process = $this->createProcess('Final');
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 90]);
        $this->receiveIntoStore($jobCard['id'], $process, 90);
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_IN_PROGRESS);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 90,
            'reason' => 'Order cut short by customer',
        ])->assertStatus(201);

        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_COMPLETED);
    }

    // Scenario 7: a completed job card must stay completed and refuse further
    // movements/approvals — a basic regression guard around the fix.
    public function test_already_completed_job_card_is_not_touched_again(): void
    {
        $process = $this->createProcess('Final');
        $jobCard = $this->createJobCard($process, 100);

        $this->logAtProcess($jobCard['id'], $process, ['ok_qty' => 100]);
        $this->receiveIntoStore($jobCard['id'], $process, 100);
        $this->assertJobCardStatus($jobCard['id'], JobCard::STATUS_COMPLETED);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/movements", [
            'from_process_id' => $process,
            'moved_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.job_card_id.0', 'This job card is completed/closed and can no longer be moved.');
    }
}

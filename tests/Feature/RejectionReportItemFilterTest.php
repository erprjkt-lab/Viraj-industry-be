<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\Process;
use App\Models\Rejection;
use App\Models\RejectionReason;
use App\Models\RejectionReview;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RejectionReportItemFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected int $processId;

    protected int $locationId;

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

        $this->processId = Process::create(['process_name' => 'Machining ' . Str::random(8)])->id;
        $this->locationId = Location::create(['code' => 'WH-' . Str::random(6), 'name' => 'Store', 'is_active' => true])->id;
    }

    /** A job card for a new item, with one rejection of $qty raised on it. */
    protected function rejectionFor(string $itemName, float $qty, ?Rejection &$rejection = null): ItemMaster
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => $itemName,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $this->processId]],
        ])->assertStatus(201);

        $jobCardId = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->locationId,
        ])->assertStatus(201)->json('data.id');

        $rejection = Rejection::create([
            'job_card_id' => $jobCardId,
            'process_id' => $this->processId,
            'rejected_qty' => $qty,
        ]);

        return $item;
    }

    public function test_rows_carry_the_item_name_and_filter_by_item(): void
    {
        $bracket = $this->rejectionFor('Bracket ' . Str::random(4), 3);
        $this->rejectionFor('Hook ' . Str::random(4), 5);

        $rows = $this->getJson("/api/v1/reports/rejections?item_id={$bracket->id}")
            ->assertStatus(200)
            ->json('data');

        $this->assertCount(1, $rows);
        $this->assertSame($bracket->item_name, $rows[0]['item_name']);
        $this->assertEquals(3, $rows[0]['rejected_qty']);
    }

    public function test_rows_split_the_raised_qty_into_rejected_rework_and_pending(): void
    {
        $item = $this->rejectionFor('Casting ' . Str::random(4), 12, $rejection);

        $blowHole = RejectionReason::create([
            'type' => RejectionReason::TYPE_REJECT,
            'code' => 'BH-' . Str::random(4),
            'reason' => 'Blow hole',
        ]);
        $oversize = RejectionReason::create([
            'type' => RejectionReason::TYPE_REWORK,
            'code' => 'OS-' . Str::random(4),
            'reason' => 'Oversize',
        ]);

        $review = fn (float $qty, int $decision, int $status, RejectionReason $reason) => RejectionReview::create([
            'rejection_id' => $rejection->id,
            'reviewed_qty' => $qty,
            'decision' => $decision,
            'reason_id' => $reason->id,
            'status' => $status,
        ]);
        $review(6, RejectionReview::DECISION_REJECT, RejectionReview::STATUS_APPROVED, $blowHole);
        $review(4, RejectionReview::DECISION_REWORK, RejectionReview::STATUS_APPROVED, $oversize);
        // Submitted but not approved yet: still pending. Same reason, listed once.
        $review(2, RejectionReview::DECISION_REJECT, RejectionReview::STATUS_SUBMITTED, $blowHole);

        $row = $this->getJson("/api/v1/reports/rejections?item_id={$item->id}")
            ->assertStatus(200)
            ->json('data.0');

        $this->assertEquals(12, $row['rejected_qty']);
        $this->assertEquals(6, $row['scrap_qty']);
        $this->assertEquals(4, $row['rework_qty']);
        $this->assertEquals(2, $row['pending_review_qty']);
        $this->assertSame('Blow hole, Oversize', $row['reason']);
        $this->assertSame("{$blowHole->code}, {$oversize->code}", $row['reason_code']);
    }
}

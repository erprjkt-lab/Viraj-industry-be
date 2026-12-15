<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\RejectionReason;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\Uom;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionOutputApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Uom $uom;
    protected Location $storeLocation;
    protected Location $fgLocation;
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

        $this->uom = Uom::create([
            'name' => 'Nos',
            'code' => 'NOS-' . Str::random(6),
            'status' => 1,
        ]);

        $this->storeLocation = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'RM Store',
            'is_active' => true,
        ]);

        $this->fgLocation = Location::create([
            'code' => 'FG-' . Str::random(6),
            'name' => 'FG Store',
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
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);

        $jobCard = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $fg->id,
            'ordered_qty' => $orderedQty,
            'output_location_id' => $this->fgLocation->id,
        ])->assertStatus(201)->json('data');

        app(StockService::class)->stockIn([
            'item_id' => $rm->id,
            'location_id' => $this->storeLocation->id,
            'qty' => 100,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->storeLocation->id, 'issued_qty' => 10],
            ],
        ])->assertStatus(201);

        return $jobCard;
    }

    protected function logPayload(int $processId, array $overrides = []): array
    {
        return array_merge([
            'process_id' => $processId,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
        ], $overrides);
    }

    public function test_rejecting_qty_at_a_non_last_step_creates_a_rejection_but_no_receipt(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $inspection = $this->createProcess('Inspection');
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $inspection]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, [
            'ok_qty' => 6,
            'rejected_qty' => 2,
        ]))->assertStatus(201);

        $rejections = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data');
        $this->assertCount(1, $rejections);
        $this->assertEquals('2.000', $rejections[0]['rejected_qty']);
        $this->assertEquals(0, $rejections[0]['review_status']);

        $receipts = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/production-receipts")->json('data');
        $this->assertCount(0, $receipts);
    }

    public function test_logging_ok_qty_at_last_step_auto_posts_finished_goods_stock(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $inspection = $this->createProcess('Inspection');
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting, $inspection]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, ['ok_qty' => 10]))
            ->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($inspection, ['ok_qty' => 9, 'rejected_qty' => 1]))
            ->assertStatus(201);

        $receipts = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/production-receipts")->json('data');
        $this->assertCount(1, $receipts);
        $this->assertEquals('9.000', $receipts[0]['received_qty']);
        $this->assertEquals($fg->id, $receipts[0]['item_id']);
        $this->assertEquals($this->fgLocation->id, $receipts[0]['store_location_id']);
        $this->assertNotNull($receipts[0]['stock_movement_id']);

        $balance = app(StockService::class)->getBalance($fg->id, $this->fgLocation->id, 'GENERAL', 'NA', 'NA');
        $this->assertEquals('9.000', $balance);

        $rejections = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data');
        $this->assertCount(1, $rejections);
    }

    public function test_a_single_step_route_posts_a_receipt_on_the_first_and_only_log(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $packing = $this->createProcess('Packing');
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$packing], 5);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($packing, ['ok_qty' => 5]))
            ->assertStatus(201);

        $receipts = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/production-receipts")->json('data');
        $this->assertCount(1, $receipts);
        $this->assertEquals('5.000', $receipts[0]['received_qty']);
    }

    public function test_rejection_can_be_fully_reviewed_via_rejection_review(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRouteAndMaterial($fg, $rm, [$cutting]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", $this->logPayload($cutting, [
            'ok_qty' => 7,
            'rejected_qty' => 3,
        ]))->assertStatus(201);

        $rejection = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals(0, $rejection['review_status']);

        $machine = $this->createItem(ItemMaster::TYPE_MACHINE);
        $reason = RejectionReason::create(['type' => RejectionReason::TYPE_REJECT, 'reason' => 'Dimension Out of Tolerance']);

        $review = $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 3,
            'decision' => 1, // REJECT
            'reason_id' => $reason->id,
            'origin_type' => 1, // INHOUSE
            'machine_id' => $machine->id,
        ])->assertStatus(201)->json('data');

        // Submitted but not yet approved — still awaiting a decision.
        $reviewed = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals(0, $reviewed['review_status']);
        $this->assertEquals('0.000', $reviewed['pending_qty']);

        $this->postJson("/api/v1/rejections/{$rejection['id']}/reviews", [
            'reviewed_qty' => 1,
            'decision' => 1,
            'reason_id' => $reason->id,
            'origin_type' => 1,
            'machine_id' => $machine->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.reviewed_qty.0', 'Reviewed quantity exceeds the pending quantity (0).');

        $this->postJson("/api/v1/rejection-reviews/{$review['id']}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1);

        $approved = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/rejections")->json('data.0');
        $this->assertEquals(1, $approved['review_status']);
    }
}

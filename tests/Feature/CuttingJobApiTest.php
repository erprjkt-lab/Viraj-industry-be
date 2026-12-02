<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CuttingJobApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Location $location;
    protected Employee $operator;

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
    }

    protected function createRawItem(array $overrides = []): ItemMaster
    {
        return ItemMaster::create(array_merge([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Steel Bar',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $overrides));
    }

    protected function seedStock(ItemMaster $item, float $qty): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $item->id,
            'location_id' => $this->location->id,
            'qty' => $qty,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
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
            'process_name' => 'Cutting ' . Str::random(8),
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

    public function test_cutting_job_creation_issues_stock(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();
        $this->seedStock($rawItem, 100);

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.issued_qty', '20.000')
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.stock_movement_id', fn ($id) => $id !== null);

        $balance = app(StockService::class)->getBalance($rawItem->id, $this->location->id, 'GENERAL', 'NA', 'NA');
        $this->assertEquals('80.000', $balance);
    }

    public function test_cutting_job_creation_fails_on_insufficient_stock(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ])->assertStatus(422)
            ->assertJsonPath('errors.qty.0', 'Insufficient stock balance for this item/location/batch/heat/serial combination.');
    }

    public function test_cutting_log_accumulates_cut_qty_and_flips_status_in_progress(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();
        $this->seedStock($rawItem, 100);

        $cuttingJob = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ])->json('data');

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/logs", [
            'qty_cut' => 8,
            'operator_id' => $this->operator->id,
        ])->assertStatus(201)->assertJsonPath('data.qty_cut', '8.000');

        $this->assertDatabaseHas('cutting_jobs', ['id' => $cuttingJob['id'], 'cut_qty' => 8, 'status' => 1]);
    }

    public function test_cutting_log_rejects_qty_exceeding_issued(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();
        $this->seedStock($rawItem, 100);

        $cuttingJob = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ])->json('data');

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/logs", [
            'qty_cut' => 25,
            'operator_id' => $this->operator->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.qty_cut.0', 'Cumulative cut quantity cannot exceed the issued quantity.');
    }

    public function test_completing_a_cutting_job_returns_offcut_and_unused_stock(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();
        $this->seedStock($rawItem, 100);

        $cuttingJob = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ])->json('data');

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/logs", [
            'qty_cut' => 15,
            'operator_id' => $this->operator->id,
        ])->assertStatus(201);

        $response = $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/complete", [
            'end_piece_qty' => 3,
            'returned_qty' => 2,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 2)
            ->assertJsonPath('data.end_piece_qty', '3.000')
            ->assertJsonPath('data.returned_qty', '2.000')
            ->assertJsonPath('data.return_stock_movement_id', fn ($id) => $id !== null);

        // 100 - 20 issued + 5 returned (3 offcut + 2 unused) = 85
        $balance = app(StockService::class)->getBalance($rawItem->id, $this->location->id, 'GENERAL', 'NA', 'NA');
        $this->assertEquals('85.000', $balance);
    }

    public function test_completion_rejects_over_accounting_beyond_issued_qty(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();
        $this->seedStock($rawItem, 100);

        $cuttingJob = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ])->json('data');

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/logs", [
            'qty_cut' => 15,
            'operator_id' => $this->operator->id,
        ])->assertStatus(201);

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/complete", [
            'end_piece_qty' => 4,
            'returned_qty' => 4,
        ])->assertStatus(422)
            ->assertJsonPath('errors.end_piece_qty.0', 'Cut + end-piece + returned quantity cannot exceed the issued quantity.');
    }

    public function test_completed_cutting_job_cannot_be_logged_or_completed_again(): void
    {
        $jobCard = $this->createJobCard();
        $rawItem = $this->createRawItem();
        $this->seedStock($rawItem, 100);

        $cuttingJob = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/cutting-jobs", [
            'raw_item_id' => $rawItem->id,
            'store_location_id' => $this->location->id,
            'issued_qty' => 20,
        ])->json('data');

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/complete", [
            'end_piece_qty' => 2,
            'returned_qty' => 0,
        ])->assertStatus(200);

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/complete", [
            'end_piece_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This cutting job has already been completed.');

        $this->postJson("/api/v1/cutting-jobs/{$cuttingJob['id']}/logs", [
            'qty_cut' => 1,
            'operator_id' => $this->operator->id,
        ])->assertStatus(422)
            ->assertJsonPath('errors.cutting_job_id.0', 'This cutting job is completed and can no longer be logged against.');
    }
}

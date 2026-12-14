<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Models\JobCardChallanRequest;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\Shift;
use App\Models\Uom;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProcessLogApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Uom $uom;
    protected Location $location;
    protected Employee $operator;
    protected Shift $shift;
    protected PartyMaster $vendor;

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

        $this->vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Outsource Vendor',
            'role' => 'vendor',
            'status' => 1,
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

    protected function createJobCardWithRoute(ItemMaster $item, array $processIds): array
    {
        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => collect($processIds)->map(fn ($id) => ['process_id' => $id])->all(),
        ])->assertStatus(201);

        return $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');
    }

    protected function issueMaterial(int $jobCardId, int $componentId, float $qty = 5): void
    {
        $this->postJson("/api/v1/job-cards/{$jobCardId}/material-issues", [
            'component_item_id' => $componentId,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => $qty],
            ],
        ])->assertStatus(201);
    }

    protected function seedStock(ItemMaster $item, float $qty): void
    {
        app(\App\Services\StockService::class)->stockIn([
            'item_id' => $item->id,
            'location_id' => $this->location->id,
            'qty' => $qty,
            'transaction_type' => \App\Models\StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);
    }

    public function test_logging_the_first_step_does_not_require_material_issue(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ])->assertStatus(201)->assertJsonPath('data.ok_qty', '5.000');

        // No material issue means no raw material stock movement.
        $this->assertDatabaseMissing('stock_movement', ['trans_id' => $jobCard['id'], 'transaction_type' => \App\Models\StockMovement::TYPE_PRODUCTION_ISSUE]);
    }

    public function test_logging_the_first_step_succeeds_after_material_is_issued(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM, ['item_name' => 'Raw Component']);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);

        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.ok_qty', '5.000');

        $this->assertDatabaseHas('job_cards', ['id' => $jobCard['id'], 'current_process_id' => $machining, 'status' => 1]);
    }

    public function test_second_step_does_not_require_material_issue(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM, ['item_name' => 'Raw Component']);
        $machining = $this->createProcess('Machining');
        $inspection = $this->createProcess('Inspection');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining, $inspection]);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);

        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ])->assertStatus(201);

        // Second step logged directly without a fresh material issue check — only the
        // first step is gated.
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $inspection,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ])->assertStatus(201);
    }

    public function test_logging_rejects_a_process_not_on_the_route(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $machining = $this->createProcess('Machining');
        $offRoute = $this->createProcess('Off Route');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $offRoute,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.process_id.0', 'This process is not part of the job card route.');
    }

    public function test_logging_rejects_both_employee_and_party_set(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);
        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $supplier = \App\Models\PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Outsource Vendor',
            'role' => 'vendor',
            'status' => 1,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'processor_party_id' => $supplier->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.processor_employee_id.0', 'Exactly one of processor_employee_id or processor_party_id must be set.');
    }

    public function test_in_house_log_requires_operator_and_shift(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);
        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'ok_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.operator_id.0', 'An in-house log requires operator_id.');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'ok_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.shift_id.0', 'An in-house log requires shift_id.');
    }

    public function test_logging_rejects_all_zero_quantities(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);
        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.ok_qty.0',
                'At least one of ok_qty, rejected_qty, or bypassed_qty must be greater than zero.'
            );
    }

    public function test_logging_rejects_quantity_exceeding_ordered_qty_at_a_step(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]); // ordered_qty = 10

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);
        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 8,
        ])->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.ok_qty.0',
                'Logged quantity at this process step cannot exceed the job card ordered quantity.'
            );
    }

    public function test_material_issue_fails_when_stock_is_insufficient(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => 5],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('errors.qty.0', 'Insufficient stock balance for this item/location/batch/heat/serial combination.');
    }

    public function test_material_issue_requires_batch_no_for_batch_tracked_item(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM, ['batch_tracking' => true]);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        $this->seedStock($rm, 100);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => 5],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('errors.batch_no.0', "The batch_no field is required for this component's tracking configuration.");
    }

    public function test_material_issue_splits_qty_across_multiple_batches(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM, ['batch_tracking' => true, 'heat_tracking' => true]);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        app(\App\Services\StockService::class)->stockIn([
            'item_id' => $rm->id,
            'location_id' => $this->location->id,
            'batch_no' => 'B-001',
            'heat_no' => 'H-001',
            'qty' => 30,
            'transaction_type' => \App\Models\StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);
        app(\App\Services\StockService::class)->stockIn([
            'item_id' => $rm->id,
            'location_id' => $this->location->id,
            'batch_no' => 'B-002',
            'heat_no' => 'H-002',
            'qty' => 10,
            'transaction_type' => \App\Models\StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'batch_no' => 'B-001', 'heat_no' => 'H-001', 'issued_qty' => 25],
                ['store_location_id' => $this->location->id, 'batch_no' => 'B-002', 'heat_no' => 'H-002', 'issued_qty' => 10],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertCount(2, $response->json('data'));

        $stockService = app(\App\Services\StockService::class);
        $this->assertEquals('5.000', $stockService->getBalance($rm->id, $this->location->id, 'B-001', 'H-001', 'NA'));
        $this->assertEquals('0.000', $stockService->getBalance($rm->id, $this->location->id, 'B-002', 'H-002', 'NA'));
    }

    public function test_material_issue_rejects_whole_request_when_one_batch_line_has_insufficient_stock(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM, ['batch_tracking' => true]);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        app(\App\Services\StockService::class)->stockIn([
            'item_id' => $rm->id,
            'location_id' => $this->location->id,
            'batch_no' => 'B-001',
            'heat_no' => 'NA',
            'qty' => 20,
            'transaction_type' => \App\Models\StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'batch_no' => 'B-001', 'issued_qty' => 5],
                ['store_location_id' => $this->location->id, 'batch_no' => 'B-001', 'issued_qty' => 999],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('errors.qty.0', 'Insufficient stock balance for this item/location/batch/heat/serial combination.');

        $stockService = app(\App\Services\StockService::class);
        $this->assertEquals('20.000', $stockService->getBalance($rm->id, $this->location->id, 'B-001', 'NA', 'NA'));

        $requirement = \App\Models\JobCardBomRequirement::where('job_card_id', $jobCard['id'])
            ->where('component_item_id', $rm->id)->first();
        $this->assertNull($requirement);
    }

    public function test_bom_requirements_are_listed_after_an_issue(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 2,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);
        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCard['id'], $rm->id, 10);

        $response = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/bom-requirements");

        $response->assertStatus(200)
            ->assertJsonPath('data.0.component_item_id', $rm->id)
            ->assertJsonPath('data.0.required_qty', '20.000') // 2 per unit * ordered_qty 10
            ->assertJsonPath('data.0.issued_qty', '10.000');
    }

    protected function issueMaterialForJobCard(int $jobCardId): void
    {
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $this->seedStock($rm, 100);
        $this->issueMaterial($jobCardId, $rm->id, 10);
    }

    protected function dispatchChallanItem(int $jobCardId, int $processId, float $qty): array
    {
        $request = $this->postJson("/api/v1/job-cards/{$jobCardId}/challan-requests", [
            'process_id' => $processId,
            'requested_qty' => $qty,
        ])->assertStatus(201)->json('data');

        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => $qty],
            ],
        ])->assertStatus(201)->json('data');

        return $challan['items'][0];
    }

    protected function outsourcedLogPayload(int $processId, int $challanItemId, array $overrides = []): array
    {
        return array_merge([
            'process_id' => $processId,
            'performed_by_type' => 2,
            'processor_party_id' => $this->vendor->id,
            'inbound_challan_item_id' => $challanItemId,
        ], $overrides);
    }

    public function test_outsourced_log_increments_received_qty_and_auto_advances_challan_to_received(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute($fg, [$heatTreat]);
        $this->issueMaterialForJobCard($jobCard['id']);

        $item = $this->dispatchChallanItem($jobCard['id'], $heatTreat, 10);

        // No operator_id/shift_id — those are shop-floor concepts and don't apply
        // to work performed at a vendor's premises.
        $this->postJson(
            "/api/v1/job-cards/{$jobCard['id']}/process-logs",
            $this->outsourcedLogPayload($heatTreat, $item['id'], ['ok_qty' => 10, 'received_doc_no' => 'VENDOR-DC-4521'])
        )->assertStatus(201)
            ->assertJsonPath('data.operator_id', null)
            ->assertJsonPath('data.shift_id', null)
            ->assertJsonPath('data.received_doc_no', 'VENDOR-DC-4521');

        $challans = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/challans")->json('data');
        $this->assertEquals(1, $challans[0]['status']); // auto-advanced to RECEIVED
        $this->assertEquals('10.000', $challans[0]['items'][0]['received_qty']);
        $this->assertEquals('0.000', $challans[0]['items'][0]['outstanding_qty']);
    }

    public function test_outsourced_log_rejects_qty_exceeding_dispatched_balance(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute($fg, [$heatTreat]);
        $this->issueMaterialForJobCard($jobCard['id']);

        $item = $this->dispatchChallanItem($jobCard['id'], $heatTreat, 6);

        $this->postJson(
            "/api/v1/job-cards/{$jobCard['id']}/process-logs",
            $this->outsourcedLogPayload($heatTreat, $item['id'], ['ok_qty' => 7])
        )->assertStatus(422)
            ->assertJsonPath('errors.ok_qty.0', 'ok_qty exceeds the outstanding dispatched balance on this challan item (6).');
    }

    public function test_outsourced_log_requires_inbound_challan_item_id(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute($fg, [$heatTreat]);
        $this->issueMaterialForJobCard($jobCard['id']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $heatTreat,
            'performed_by_type' => 2,
            'processor_party_id' => $this->vendor->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('errors.inbound_challan_item_id.0', 'An outsourced log requires inbound_challan_item_id.');
    }

    public function test_outsourced_log_rejects_challan_item_from_a_different_job_card(): void
    {
        $fgA = $this->createItem(ItemMaster::TYPE_FG);
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCardA = $this->createJobCardWithRoute($fgA, [$heatTreat]);
        $this->issueMaterialForJobCard($jobCardA['id']);
        $item = $this->dispatchChallanItem($jobCardA['id'], $heatTreat, 10);

        $fgB = $this->createItem(ItemMaster::TYPE_FG);
        $jobCardB = $this->createJobCardWithRoute($fgB, [$heatTreat]);
        $this->issueMaterialForJobCard($jobCardB['id']);

        $this->postJson(
            "/api/v1/job-cards/{$jobCardB['id']}/process-logs",
            $this->outsourcedLogPayload($heatTreat, $item['id'], ['ok_qty' => 5])
        )->assertStatus(422)
            ->assertJsonPath('errors.inbound_challan_item_id.0', 'This challan item does not match the job card/process being logged.');
    }

    public function test_inhouse_log_rejects_qty_that_is_currently_dispatched_to_a_vendor(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute($fg, [$heatTreat]); // ordered_qty = 10
        $this->issueMaterialForJobCard($jobCard['id']);

        // send 6 of the 10 out to the vendor, not yet received back
        $this->dispatchChallanItem($jobCard['id'], $heatTreat, 6);

        // only 4 left in-house (10 ordered - 6 currently out with the vendor)
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $heatTreat,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.ok_qty.0',
                'Logged quantity would exceed the balance still available after outstanding challan dispatches (4).'
            );

        // 4 is fine
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $heatTreat,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 4,
        ])->assertStatus(201);
    }

    public function test_inhouse_log_consumes_pending_challan_request_balance(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $machining = $this->createProcess('Machining');
        $jobCard = $this->createJobCardWithRoute($fg, [$machining]);
        $this->issueMaterialForJobCard($jobCard['id']);

        $request = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $machining,
            'requested_qty' => 10,
        ])->json('data');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 4,
        ])->assertStatus(201);

        $afterFirst = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests")->json('data'))->first();
        $this->assertEquals('6.000', $afterFirst['pending_qty']);
        $this->assertEquals(JobCardChallanRequest::STATUS_PENDING, $afterFirst['status']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $machining,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => 6,
        ])->assertStatus(201);

        $afterSecond = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests")->json('data'))->first();
        $this->assertEquals('0.000', $afterSecond['pending_qty']);
        $this->assertEquals(JobCardChallanRequest::STATUS_FULFILLED, $afterSecond['status']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\PartyMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InspectionReportApiTest extends TestCase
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

    protected function createProcess(string $label, bool $inspectionRequired = true): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => $label . ' ' . Str::random(8),
            'inspection_required' => $inspectionRequired,
        ])->json('data.id');
    }

    protected function createJobCard(int $processId): array
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $processId]],
        ])->assertStatus(201);

        return $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');
    }

    protected function createParameter(array $jobCard, int $processId, array $overrides = []): int
    {
        return $this->postJson("/api/v1/items/{$jobCard['item_id']}/inspection-parameters", array_merge([
            'process_id' => $processId,
            'param_type' => 1,
            'parameter' => 'Outer Diameter',
            'specification' => '10 +/- 0.1mm',
            'min' => 9.9,
            'max' => 10.1,
        ], $overrides))->assertStatus(201)->json('data.id');
    }

    public function test_report_lifecycle_submitted_to_approved(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);
        $parameterId = $this->createParameter($jobCard, $process);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
            'ok_qty' => 9,
            'rejected_qty' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 1) // already Submitted — no Draft, no separate submit step
            ->assertJsonPath('data.item_id', $jobCard['item_id'])
            ->json('data');

        $this->assertNotEmpty($report['report_number']);

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/readings", [
            'parameter_id' => $parameterId,
            'measured_value' => 10.0,
        ])->assertStatus(201)
            ->assertJsonPath('data.result', 1) // pass
            ->assertJsonPath('data.tolerance_min', '9.9000')
            ->assertJsonPath('data.tolerance_max', '10.1000');

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 2);

        $approved = $this->getJson("/api/v1/inspection-reports/{$report['id']}")->json('data');
        $this->assertNotNull($approved['approved_by']);
        $this->assertNotNull($approved['approved_at']);
    }

    public function test_fir_rejected_on_a_process_not_marked_inspection_required(): void
    {
        $process = $this->createProcess('Machining', false);
        $jobCard = $this->createJobCard($process);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
            'report_type' => 2,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.process_id.0',
                'This process is not marked as requiring inspection. A Final Inspection Report (FIR) can only be created against a process with inspection_required enabled — use IPR (report_type: 1) for other steps.'
            );
    }

    public function test_ipr_allowed_on_a_process_not_marked_inspection_required(): void
    {
        $process = $this->createProcess('Machining', false);
        $jobCard = $this->createJobCard($process);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
            'report_type' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('data.report_type', 1);
    }

    public function test_report_can_be_created_with_nested_readings_in_a_single_call(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);
        $parameterId = $this->createParameter($jobCard, $process);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
            'sampling_qty' => 5,
            'readings' => [
                ['parameter_id' => $parameterId, 'measured_value' => 10.0],
                ['parameter_id' => $parameterId, 'measured_value' => 10.5],
            ],
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 1) // already Submitted on creation
            ->assertJsonCount(2, 'data.readings')
            ->assertJsonPath('data.readings.0.result', 1) // pass
            ->assertJsonPath('data.readings.1.result', 2) // fail
            ->json('data');
    }

    public function test_incoming_report_can_be_created_with_nested_readings_in_a_single_call(): void
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $supplier = PartyMaster::create([
            'party_code' => 'S-' . Str::random(6),
            'party_name' => 'Test Supplier',
            'role' => 'supplier',
            'status' => 1,
        ]);

        $grn = Grn::create([
            'grn_no' => 'GRN-' . Str::random(8),
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'status' => 0,
        ]);

        $grnItem = GrnItem::create([
            'grn_id' => $grn->id,
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]);

        $process = $this->createProcess('Incoming Inspection');
        $parameterId = $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 1,
            'parameter' => 'Thickness',
            'specification' => '2.0 +/- 0.1mm',
            'min' => 1.9,
            'max' => 2.1,
        ])->assertStatus(201)->json('data.id');

        $report = $this->postJson("/api/v1/grn-items/{$grnItem->id}/iir-reports", [
            'sampling_qty' => 5,
            'readings' => [
                ['parameter_id' => $parameterId, 'measured_value' => 2.0],
            ],
        ])->assertStatus(201)
            ->assertJsonPath('data.report_type', 3) // INCOMING
            ->assertJsonPath('data.status', 1) // already Submitted on creation
            ->assertJsonPath('data.grn_item_id', $grnItem->id)
            ->assertJsonCount(1, 'data.readings')
            ->assertJsonPath('data.readings.0.result', 1) // pass
            ->json('data');
    }

    public function test_report_pdf_downloads(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);
        $parameterId = $this->createParameter($jobCard, $process);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
        ])->json('data');

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/readings", [
            'parameter_id' => $parameterId,
            'measured_value' => 10.0,
        ])->assertStatus(201);

        $response = $this->get("/api/v1/inspection-reports/{$report['id']}/pdf");

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_fillable_parameters_for_fir_only_returns_fir_tagged_parameters(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);

        $firParamId = $this->createParameter($jobCard, $process, [
            'parameter' => 'Final Check',
            'control_method' => 'FIR',
        ]);
        $this->createParameter($jobCard, $process, [
            'parameter' => 'In-Process Check',
            'control_method' => 'IPR',
        ]);
        $this->createParameter($jobCard, $process, [
            'parameter' => 'Unrelated Check',
            'control_method' => 'Visual',
        ]);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
            'report_type' => 2,
        ])->json('data');

        $this->getJson("/api/v1/inspection-reports/{$report['id']}/fillable-parameters")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firParamId)
            ->assertJsonPath('data.0.control_method', 'FIR');
    }

    public function test_fillable_parameters_for_ipr_only_returns_ipr_tagged_parameters(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);

        $this->createParameter($jobCard, $process, [
            'parameter' => 'Final Check',
            'control_method' => 'FIR',
        ]);
        $iprParamId = $this->createParameter($jobCard, $process, [
            'parameter' => 'In-Process Check',
            'control_method' => 'IPR',
        ]);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
            'report_type' => 1,
        ])->json('data');

        $this->getJson("/api/v1/inspection-reports/{$report['id']}/fillable-parameters")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $iprParamId)
            ->assertJsonPath('data.0.control_method', 'IPR');
    }

    public function test_fillable_parameters_for_iir_only_returns_iir_tagged_parameters_for_the_item(): void
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $supplier = PartyMaster::create([
            'party_code' => 'S-' . Str::random(6),
            'party_name' => 'Test Supplier',
            'role' => 'supplier',
            'status' => 1,
        ]);

        $grn = Grn::create([
            'grn_no' => 'GRN-' . Str::random(8),
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'status' => 0,
        ]);

        $grnItem = GrnItem::create([
            'grn_id' => $grn->id,
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]);

        $process = $this->createProcess('Incoming Inspection');

        $iirParamId = $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 1,
            'parameter' => 'Thickness',
            'specification' => '2.0 +/- 0.1mm',
            'control_method' => 'IIR',
        ])->json('data.id');

        $this->postJson("/api/v1/items/{$item->id}/inspection-parameters", [
            'process_id' => $process,
            'param_type' => 1,
            'parameter' => 'Unrelated Final Check',
            'specification' => 'OK',
            'control_method' => 'FIR',
        ]);

        $report = $this->postJson("/api/v1/grn-items/{$grnItem->id}/iir-reports", [])
            ->assertStatus(201)->json('data');

        $this->getJson("/api/v1/inspection-reports/{$report['id']}/fillable-parameters")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $iirParamId)
            ->assertJsonPath('data.0.control_method', 'IIR');
    }

    public function test_reading_out_of_tolerance_is_marked_fail(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);
        $parameterId = $this->createParameter($jobCard, $process);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
        ])->json('data');

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/readings", [
            'parameter_id' => $parameterId,
            'measured_value' => 10.5, // above max 10.1
        ])->assertStatus(201)
            ->assertJsonPath('data.result', 2); // fail
    }

    public function test_readings_cannot_be_added_after_approval(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);
        $parameterId = $this->createParameter($jobCard, $process);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
        ])->json('data');

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/readings", [
            'parameter_id' => $parameterId,
            'measured_value' => 10.0,
        ])->assertStatus(201);

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/readings", [
            'parameter_id' => $parameterId,
            'measured_value' => 10.0,
        ])->assertStatus(422)
            ->assertJsonPath('errors.inspection_report_id.0', 'Readings can only be added before the report is approved.');
    }

    public function test_approve_rejects_an_already_approved_report(): void
    {
        $process = $this->createProcess('Inspection');
        $jobCard = $this->createJobCard($process);

        $report = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/inspection-reports", [
            'process_id' => $process,
        ])->json('data');

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a submitted inspection report can be approved.');
    }
}

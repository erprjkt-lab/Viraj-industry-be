<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\Location;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardChallanRequestApiTest extends TestCase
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

    protected function createProcess(string $label): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => $label . ' ' . Str::random(8),
        ])->json('data.id');
    }

    protected function createJobCardWithRoute(array $processIds): array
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

    protected function issueMaterialForJobCard(int $jobCardId): void
    {
        $rm = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        app(\App\Services\StockService::class)->stockIn([
            'item_id' => $rm->id,
            'location_id' => $this->location->id,
            'qty' => 100,
            'transaction_type' => \App\Models\StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $this->postJson("/api/v1/job-cards/{$jobCardId}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => 10],
            ],
        ])->assertStatus(201);
    }

    public function test_challan_request_can_be_created_for_a_route_process(): void
    {
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute([$heatTreat]);
        $this->issueMaterialForJobCard($jobCard['id']);

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 9,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.job_card_id', $jobCard['id'])
            ->assertJsonPath('data.process_id', $heatTreat)
            ->assertJsonPath('data.requested_qty', '9.000')
            ->assertJsonPath('data.pending_qty', '9.000')
            ->assertJsonPath('data.status', 0);
    }

    public function test_challan_request_at_first_step_is_blocked_without_a_material_issue(): void
    {
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute([$heatTreat]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 9,
        ])->assertStatus(422)
            ->assertJsonPath('errors.material.0', 'Material must be issued for this job card before an outsource request can be raised at the first process step.');
    }

    public function test_challan_request_at_second_step_does_not_require_material_issue(): void
    {
        $cutting = $this->createProcess('Cutting');
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute([$cutting, $heatTreat]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 9,
        ])->assertStatus(201);
    }

    public function test_challan_request_rejects_process_not_on_route(): void
    {
        $heatTreat = $this->createProcess('Heat Treat');
        $offRoute = $this->createProcess('Plating');
        $jobCard = $this->createJobCardWithRoute([$heatTreat]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $offRoute,
            'requested_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('errors.process_id.0', 'This process is not part of the job card route.');
    }

    public function test_challan_request_is_rejected_when_job_card_closed(): void
    {
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute([$heatTreat]);

        JobCard::whereKey($jobCard['id'])->update(['status' => JobCard::STATUS_CLOSED]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('errors.job_card_id.0', 'This job card is completed/closed and can no longer be challan requested.');
    }

    public function test_challan_request_rejects_qty_exceeding_available_balance_at_process(): void
    {
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCard = $this->createJobCardWithRoute([$heatTreat]); // ordered_qty = 10
        $this->issueMaterialForJobCard($jobCard['id']);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 7,
        ])->assertStatus(201);

        // only 3 left (10 ordered - 7 already claimed by the first request)
        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('errors.requested_qty.0', 'Requested quantity exceeds the pending regular balance at this process (3).');
    }

    public function test_pending_requests_lists_across_job_cards(): void
    {
        $heatTreat = $this->createProcess('Heat Treat');
        $jobCardA = $this->createJobCardWithRoute([$heatTreat]);
        $jobCardB = $this->createJobCardWithRoute([$heatTreat]);
        $this->issueMaterialForJobCard($jobCardA['id']);
        $this->issueMaterialForJobCard($jobCardB['id']);

        $this->postJson("/api/v1/job-cards/{$jobCardA['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 4,
        ])->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCardB['id']}/challan-requests", [
            'process_id' => $heatTreat,
            'requested_qty' => 6,
        ])->assertStatus(201);

        $pending = $this->getJson('/api/v1/challan-requests/pending')->assertStatus(200)->json('data');

        $jobCardIds = collect($pending)->pluck('job_card_id')->all();
        $this->assertContains($jobCardA['id'], $jobCardIds);
        $this->assertContains($jobCardB['id'], $jobCardIds);
    }
}

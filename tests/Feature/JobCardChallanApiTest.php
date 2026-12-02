<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\PartyMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardChallanApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Location $location;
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

        $this->location = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Store',
            'is_active' => true,
        ]);

        $this->vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Outsource Vendor',
            'role' => 'vendor',
            'status' => 1,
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

    protected function createChallanRequest(int $jobCardId, int $processId, float $qty): array
    {
        $this->issueMaterialForJobCard($jobCardId);

        return $this->postJson("/api/v1/job-cards/{$jobCardId}/challan-requests", [
            'process_id' => $processId,
            'requested_qty' => $qty,
        ])->assertStatus(201)->json('data');
    }

    public function test_challan_bundles_items_from_different_job_cards_under_one_vendor_and_number(): void
    {
        $cuttingA = $this->createProcess('Cutting');
        $jobCardA = $this->createJobCardWithRoute([$cuttingA]);
        $requestA = $this->createChallanRequest($jobCardA['id'], $cuttingA, 9);

        $platingB = $this->createProcess('Plating');
        $jobCardB = $this->createJobCardWithRoute([$platingB]);
        $requestB = $this->createChallanRequest($jobCardB['id'], $platingB, 4);

        $response = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $requestA['id'], 'dispatched_qty' => 9],
                ['challan_request_id' => $requestB['id'], 'dispatched_qty' => 4],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.destination_party_id', $this->vendor->id)
            ->assertJsonCount(2, 'data.items');

        $challan = $response->json('data');
        $this->assertNotEmpty($challan['challan_number']);
        $this->assertEqualsCanonicalizing(
            [$jobCardA['id'], $jobCardB['id']],
            collect($challan['items'])->pluck('job_card_id')->all()
        );

        $requestAAfter = collect($this->getJson("/api/v1/job-cards/{$jobCardA['id']}/challan-requests")->json('data'))->first();
        $this->assertEquals('0.000', $requestAAfter['pending_qty']);
        $this->assertEquals(1, $requestAAfter['status']);
    }

    public function test_challan_item_rate_computes_amount(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 9);

        $response = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 9, 'rate' => 12.5],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.rate', '12.50')
            ->assertJsonPath('data.items.0.amount', '112.50');
    }

    public function test_challan_item_rate_is_optional(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 9);

        $response = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 9],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.rate', null)
            ->assertJsonPath('data.items.0.amount', null);
    }

    public function test_challan_dispatch_cannot_exceed_pending_balance_on_request(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 5);

        $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 6],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('errors.dispatched_qty.0', 'Dispatched quantity exceeds the pending balance on this request (5).');
    }

    public function test_partial_dispatch_leaves_remaining_balance_pending_for_a_later_challan(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 9);

        $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 5],
            ],
        ])->assertStatus(201);

        $afterFirst = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests")->json('data'))->first();
        $this->assertEquals('4.000', $afterFirst['pending_qty']);
        $this->assertEquals(0, $afterFirst['status']);

        $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 4],
            ],
        ])->assertStatus(201);

        $afterSecond = collect($this->getJson("/api/v1/job-cards/{$jobCard['id']}/challan-requests")->json('data'))->first();
        $this->assertEquals('0.000', $afterSecond['pending_qty']);
        $this->assertEquals(1, $afterSecond['status']);
    }

    public function test_challan_cannot_be_closed_before_received(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 5);

        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 5],
            ],
        ])->json('data');

        $this->patchJson("/api/v1/challans/{$challan['id']}/close")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A challan must be received before it can be closed.');
    }

    public function test_challan_cannot_be_marked_received_twice(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 5);

        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 5],
            ],
        ])->json('data');

        $this->patchJson("/api/v1/challans/{$challan['id']}/received")->assertStatus(200);

        $this->patchJson("/api/v1/challans/{$challan['id']}/received")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only an open challan can be marked received.');
    }

    public function test_challan_lifecycle_open_to_received_to_closed(): void
    {
        $cutting = $this->createProcess('Cutting');
        $jobCard = $this->createJobCardWithRoute([$cutting]);
        $request = $this->createChallanRequest($jobCard['id'], $cutting, 5);

        $challan = $this->postJson('/api/v1/challans', [
            'destination_party_id' => $this->vendor->id,
            'items' => [
                ['challan_request_id' => $request['id'], 'dispatched_qty' => 5],
            ],
        ])->assertStatus(201)->json('data');

        $this->patchJson("/api/v1/challans/{$challan['id']}/received")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1);

        $this->patchJson("/api/v1/challans/{$challan['id']}/close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 2);
    }
}

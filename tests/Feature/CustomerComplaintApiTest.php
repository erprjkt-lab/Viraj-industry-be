<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerComplaintApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Location $location;
    protected PartyMaster $customer;
    protected ItemMaster $item;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $employee = Employee::create([
            'name' => 'Test User',
            'email' => 'test-' . Str::random(10) . '@example.com',
            'username' => 'test-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($employee, ['*']);

        $this->location = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Returns Store',
            'is_active' => true,
        ]);

        $this->customer = PartyMaster::create([
            'party_code' => 'C-' . Str::random(6),
            'party_name' => 'Test Customer',
            'role' => 'customer',
            'status' => 1,
        ]);

        $this->item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function basePayload(array $overrides = []): array
    {
        return array_merge([
            'complaint_date' => now()->toDateString(),
            'party_id' => $this->customer->id,
            'item_id' => $this->item->id,
            'complaint_description' => 'Surface scratches found on delivery.',
        ], $overrides);
    }

    public function test_complaint_without_return_does_not_touch_stock(): void
    {
        $response = $this->postJson('/api/v1/customer-complaints', $this->basePayload())
            ->assertStatus(201)
            ->assertJsonPath('data.product_returned', false)
            ->assertJsonPath('data.stock_movement_id', null)
            ->assertJsonPath('data.status', 0);

        $this->assertNotNull($response->json('data.complaint_number'));

        $balance = app(StockService::class)->getBalance($this->item->id, $this->location->id, 'GENERAL', 'NA', 'NA');
        $this->assertEquals('0.000', $balance);
    }

    public function test_complaint_with_return_credits_stock_and_stores_image(): void
    {
        $response = $this->post('/api/v1/customer-complaints', $this->basePayload([
            'product_returned' => true,
            'return_location_id' => $this->location->id,
            'batch_no' => 'B-001',
            'returned_qty' => 4,
            'defect_image' => UploadedFile::fake()->image('defect.jpg'),
        ]), ['Accept' => 'application/json'])->assertStatus(201)
            ->assertJsonPath('data.product_returned', true)
            ->json('data');

        $this->assertNotNull($response['stock_movement_id']);
        $this->assertNotNull($response['defect_image']);
        $this->assertNotNull($response['defect_image_url']);

        Storage::disk('public')->assertExists($response['defect_image']);

        $balance = app(StockService::class)->getBalance($this->item->id, $this->location->id, 'B-001', 'NA', 'NA');
        $this->assertEquals('4.000', $balance);
    }

    public function test_return_fields_are_required_when_product_returned_true(): void
    {
        $this->postJson('/api/v1/customer-complaints', $this->basePayload([
            'product_returned' => true,
        ]))->assertStatus(422)
            ->assertJsonPath('errors.return_location_id.0', 'The return_location_id field is required when product_returned is true.');
    }

    public function test_party_must_be_an_active_customer(): void
    {
        $vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Test Vendor',
            'role' => 'vendor',
            'status' => 1,
        ]);

        $this->postJson('/api/v1/customer-complaints', $this->basePayload([
            'party_id' => $vendor->id,
        ]))->assertStatus(422)
            ->assertJsonPath('errors.party_id.0', 'The selected party is not a valid active customer.');
    }

    public function test_resolution_creation_moves_status_to_resolved_and_stores_document(): void
    {
        $complaint = $this->postJson('/api/v1/customer-complaints', $this->basePayload())
            ->assertStatus(201)->json('data');

        $resolution = $this->post("/api/v1/customer-complaints/{$complaint['id']}/resolutions", [
            'report_number' => '8D-001',
            'action_taken' => 'Re-inspected batch, retrained operator.',
            'report_document' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(201)->json('data');

        $this->assertNotNull($resolution['report_document']);
        Storage::disk('public')->assertExists($resolution['report_document']);

        $reloaded = $this->getJson("/api/v1/customer-complaints/{$complaint['id']}")->json('data');
        $this->assertEquals(2, $reloaded['status']); // RESOLVED
    }

    public function test_close_is_blocked_before_any_resolution(): void
    {
        $complaint = $this->postJson('/api/v1/customer-complaints', $this->basePayload())
            ->assertStatus(201)->json('data');

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/close")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A complaint can only be closed once it has a recorded resolution.');
    }

    public function test_close_succeeds_after_a_resolution_and_blocks_further_resolutions(): void
    {
        $complaint = $this->postJson('/api/v1/customer-complaints', $this->basePayload())
            ->assertStatus(201)->json('data');

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/resolutions", [
            'report_number' => '8D-002',
            'action_taken' => 'Root cause fixed.',
        ])->assertStatus(201);

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 3); // CLOSED

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/resolutions", [
            'report_number' => '8D-003',
            'action_taken' => 'Should not be allowed.',
        ])->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This complaint is already closed and cannot take further resolutions.');
    }

    public function test_start_review_transitions_open_to_in_review(): void
    {
        $complaint = $this->postJson('/api/v1/customer-complaints', $this->basePayload())
            ->assertStatus(201)->json('data');

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/start-review")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1); // IN_REVIEW
    }

    public function test_delete_reverses_the_stock_return_and_soft_deletes(): void
    {
        $complaint = $this->post('/api/v1/customer-complaints', $this->basePayload([
            'product_returned' => true,
            'return_location_id' => $this->location->id,
            'batch_no' => 'B-DEL-01',
            'returned_qty' => 3,
        ]), ['Accept' => 'application/json'])->assertStatus(201)->json('data');

        $this->assertEquals(
            '3.000',
            app(StockService::class)->getBalance($this->item->id, $this->location->id, 'B-DEL-01', 'NA', 'NA')
        );

        $this->deleteJson("/api/v1/customer-complaints/{$complaint['id']}")->assertStatus(200);

        $this->assertSoftDeleted('customer_complaints', ['id' => $complaint['id']]);
        $this->assertEquals(
            '0.000',
            app(StockService::class)->getBalance($this->item->id, $this->location->id, 'B-DEL-01', 'NA', 'NA')
        );
    }

    public function test_delete_is_blocked_once_closed(): void
    {
        $complaint = $this->postJson('/api/v1/customer-complaints', $this->basePayload())
            ->assertStatus(201)->json('data');

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/resolutions", [
            'report_number' => '8D-004',
            'action_taken' => 'Fixed.',
        ])->assertStatus(201);

        $this->postJson("/api/v1/customer-complaints/{$complaint['id']}/close")->assertStatus(200);

        $this->deleteJson("/api/v1/customer-complaints/{$complaint['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A closed complaint can no longer be deleted.');
    }
}

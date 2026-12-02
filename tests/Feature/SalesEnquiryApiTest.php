<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use App\Models\SalesEnquiry;
use App\Models\Uom;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesEnquiryApiTest extends TestCase
{
    use DatabaseTransactions;

    protected PartyMaster $customer;
    protected ItemMaster $item;
    protected Uom $uom;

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

        $this->customer = PartyMaster::create([
            'party_code' => 'C-' . Str::random(6),
            'party_name' => 'Test Customer',
            'role' => 'customer',
            'status' => 1,
        ]);

        $this->uom = Uom::create([
            'name' => 'Numbers',
            'code' => 'NOS-' . Str::random(6),
            'status' => 1,
        ]);

        $this->item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Bracket',
            'uom_id' => $this->uom->id,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function enquiryPayload(array $overrides = []): array
    {
        return array_merge([
            'enquiry_date' => now()->toDateString(),
            'party_id' => $this->customer->id,
            'items' => [
                ['item_id' => $this->item->id, 'uom_id' => $this->uom->id, 'qty' => 10, 'annual_volume' => 500],
            ],
        ], $overrides);
    }

    public function test_enquiry_can_be_created_with_items(): void
    {
        $response = $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'OPEN')
            ->assertJsonPath('data.party_id', $this->customer->id)
            ->assertJsonPath('data.items.0.qty', '10.0000');

        $this->assertNotEmpty($response->json('data.enquiry_number'));
    }

    public function test_enquiry_rejects_non_customer_party(): void
    {
        $vendor = PartyMaster::create([
            'party_code' => 'V-' . Str::random(6),
            'party_name' => 'Test Vendor',
            'role' => 'vendor',
            'status' => 1,
        ]);

        $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload(['party_id' => $vendor->id]))
            ->assertStatus(422)
            ->assertJsonPath('errors.party_id.0', 'The selected customer is invalid or inactive.');
    }

    public function test_enquiry_can_be_closed(): void
    {
        $enquiry = $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload())->json('data');

        $this->postJson("/api/v1/sales-enquiries/{$enquiry['id']}/close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CLOSED');
    }

    public function test_closed_enquiry_cannot_be_edited(): void
    {
        $enquiry = $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload())->json('data');
        $this->postJson("/api/v1/sales-enquiries/{$enquiry['id']}/close")->assertStatus(200);

        $this->putJson("/api/v1/sales-enquiries/{$enquiry['id']}", ['remarks' => 'too late'])
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This sales enquiry can no longer be edited.');
    }

    public function test_enquiry_can_only_be_deleted_while_open(): void
    {
        $enquiry = $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload())->json('data');
        $this->postJson("/api/v1/sales-enquiries/{$enquiry['id']}/close")->assertStatus(200);

        $this->deleteJson("/api/v1/sales-enquiries/{$enquiry['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A sales enquiry can only be deleted while open.');
    }

    public function test_enquiry_delete_succeeds_while_open(): void
    {
        $enquiry = $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload())->json('data');

        $this->deleteJson("/api/v1/sales-enquiries/{$enquiry['id']}")->assertStatus(200);
        $this->assertSoftDeleted('sales_enquiries', ['id' => $enquiry['id']]);
    }

    public function test_enquiries_list_filters_by_status(): void
    {
        $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload())->assertStatus(201);
        $closed = $this->postJson('/api/v1/sales-enquiries', $this->enquiryPayload())->json('data');
        $this->postJson("/api/v1/sales-enquiries/{$closed['id']}/close")->assertStatus(200);

        $response = $this->getJson('/api/v1/sales-enquiries?status=' . SalesEnquiry::STATUS_CLOSED);

        $response->assertStatus(200);
        $statuses = collect($response->json('data'))->pluck('status')->unique()->all();
        $this->assertEquals([SalesEnquiry::STATUS_CLOSED], $statuses);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use App\Models\Uom;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesQuotationApiTest extends TestCase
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

    protected function createEnquiry(): array
    {
        return $this->postJson('/api/v1/sales-enquiries', [
            'enquiry_date' => now()->toDateString(),
            'party_id' => $this->customer->id,
            'items' => [
                ['item_id' => $this->item->id, 'uom_id' => $this->uom->id, 'qty' => 10],
            ],
        ])->assertStatus(201)->json('data');
    }

    protected function quotationLine(array $overrides = []): array
    {
        return array_merge([
            'item_id' => $this->item->id,
            'uom_id' => $this->uom->id,
            'qty' => 10,
            'rate' => 500,
            'tax_percent' => 18,
        ], $overrides);
    }

    public function test_manual_quotation_computes_tax_and_line_total(): void
    {
        $response = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'SENT')
            ->assertJsonPath('data.revision_no', 1)
            ->assertJsonPath('data.items.0.tax_amount', '900.0000')
            ->assertJsonPath('data.items.0.line_total', '5900.0000');
    }

    public function test_quotation_from_enquiry_marks_enquiry_quoted(): void
    {
        $enquiry = $this->createEnquiry();

        $response = $this->postJson("/api/v1/sales-quotations/from-enquiry/{$enquiry['id']}", [
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine(['sales_enquiry_item_id' => $enquiry['items'][0]['id']])],
        ]);

        $response->assertStatus(201)->assertJsonPath('data.sales_enquiry_id', $enquiry['id']);

        $this->getJson("/api/v1/sales-enquiries/{$enquiry['id']}")
            ->assertJsonPath('data.status', 'QUOTED');
    }

    public function test_quotation_rejects_enquiry_item_from_a_different_enquiry(): void
    {
        $enquiryA = $this->createEnquiry();
        $enquiryB = $this->createEnquiry();

        $this->postJson("/api/v1/sales-quotations/from-enquiry/{$enquiryB['id']}", [
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine(['sales_enquiry_item_id' => $enquiryA['items'][0]['id']])],
        ])->assertStatus(422)
            ->assertJsonPath('errors.items.0', 'One or more items do not belong to the referenced sales enquiry.');
    }

    public function test_quotation_lifecycle_sent_to_accepted(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'SENT') // no Draft, no separate send step
            ->json('data');

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/accept")
            ->assertStatus(200)->assertJsonPath('data.status', 'ACCEPTED');
    }

    public function test_accept_rejects_an_already_accepted_quotation(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ])->json('data');

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/accept")->assertStatus(200);

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/accept")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a sent sales quotation can be accepted.');
    }

    public function test_revise_creates_a_new_quotation_and_freezes_the_original(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ])->json('data');

        $revised = $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/revise")
            ->assertStatus(201)
            ->assertJsonPath('data.revision_no', 2)
            ->assertJsonPath('data.previous_quotation_id', $quotation['id'])
            ->json('data');

        $this->assertNotEquals($quotation['id'], $revised['id']);

        $this->getJson("/api/v1/sales-quotations/{$quotation['id']}")
            ->assertJsonPath('data.status', 'REVISED');
    }

    public function test_accepted_quotation_cannot_be_revised(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ])->json('data');

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/accept")->assertStatus(200);

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/revise")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This sales quotation cannot be revised.');
    }

    public function test_quotation_can_be_deleted_while_sent_but_not_after_acceptance(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ])->json('data');

        $another = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [$this->quotationLine()],
        ])->json('data');

        $this->postJson("/api/v1/sales-quotations/{$another['id']}/accept")->assertStatus(200);

        $this->deleteJson("/api/v1/sales-quotations/{$another['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A sales quotation can only be deleted while still in Sent status.');

        $this->deleteJson("/api/v1/sales-quotations/{$quotation['id']}")->assertStatus(200);
    }
}

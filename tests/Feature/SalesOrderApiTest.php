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

class SalesOrderApiTest extends TestCase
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

    protected function orderLine(array $overrides = []): array
    {
        return array_merge([
            'item_id' => $this->item->id,
            'uom_id' => $this->uom->id,
            'qty' => 10,
            'rate' => 500,
            'tax_percent' => 18,
        ], $overrides);
    }

    protected function createAcceptedQuotation(float $rate = 500): array
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $this->item->id,
                'uom_id' => $this->uom->id,
                'qty' => 10,
                'rate' => $rate,
                'tax_percent' => 18,
            ]],
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/accept")->assertStatus(200);

        return $quotation;
    }

    public function test_direct_order_computes_tax_and_line_total(): void
    {
        $response = $this->postJson('/api/v1/sales-orders', [
            'party_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [$this->orderLine()],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.items.0.tax_amount', '900.0000')
            ->assertJsonPath('data.items.0.line_total', '5900.0000');
    }

    public function test_order_from_quotation_requires_accepted_status(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [['item_id' => $this->item->id, 'uom_id' => $this->uom->id, 'qty' => 10, 'rate' => 500]],
        ])->json('data');

        $this->postJson("/api/v1/sales-orders/from-quotation/{$quotation['id']}", [])
            ->assertStatus(422)
            ->assertJsonPath('errors.sales_quotation_id.0', 'Only an accepted sales quotation can be converted into a sales order.');
    }

    public function test_order_from_quotation_snapshots_quotation_rate_by_default(): void
    {
        $quotation = $this->createAcceptedQuotation(500);

        $response = $this->postJson("/api/v1/sales-orders/from-quotation/{$quotation['id']}", []);

        $response->assertStatus(201)
            ->assertJsonPath('data.sales_quotation_id', $quotation['id'])
            ->assertJsonPath('data.items.0.rate', '500.0000')
            ->assertJsonPath('data.items.0.quoted_rate', null);
    }

    public function test_order_from_quotation_keeps_quoted_rate_when_overridden(): void
    {
        $quotation = $this->createAcceptedQuotation(500);

        $response = $this->postJson("/api/v1/sales-orders/from-quotation/{$quotation['id']}", [
            'items' => [
                ['sales_quotation_item_id' => $quotation['items'][0]['id'], 'rate' => 480],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.rate', '480.0000')
            ->assertJsonPath('data.items.0.quoted_rate', '500.0000')
            ->assertJsonPath('data.items.0.tax_amount', '864.0000')
            ->assertJsonPath('data.items.0.line_total', '5664.0000');
    }

    public function test_only_one_order_can_be_created_per_quotation(): void
    {
        $quotation = $this->createAcceptedQuotation();

        $this->postJson("/api/v1/sales-orders/from-quotation/{$quotation['id']}", [])->assertStatus(201);

        $this->postJson("/api/v1/sales-orders/from-quotation/{$quotation['id']}", [])
            ->assertStatus(422)
            ->assertJsonPath('errors.sales_quotation_id.0', 'A sales order already exists for this sales quotation.');
    }

    public function test_order_approval_sets_status_and_approver(): void
    {
        $order = $this->postJson('/api/v1/sales-orders', [
            'party_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [$this->orderLine()],
        ])->json('data');

        $response = $this->postJson("/api/v1/sales-orders/{$order['id']}/approve");

        $response->assertStatus(200)->assertJsonPath('data.status', 'CONFIRMED');
        $this->assertNotNull($response->json('data.approved_by'));
    }

    public function test_order_cannot_be_approved_twice(): void
    {
        $order = $this->postJson('/api/v1/sales-orders', [
            'party_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [$this->orderLine()],
        ])->json('data');

        $this->postJson("/api/v1/sales-orders/{$order['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/sales-orders/{$order['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a draft sales order can be approved.');
    }

    public function test_order_can_only_be_edited_or_deleted_while_draft(): void
    {
        $order = $this->postJson('/api/v1/sales-orders', [
            'party_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [$this->orderLine()],
        ])->json('data');

        $this->postJson("/api/v1/sales-orders/{$order['id']}/approve")->assertStatus(200);

        $this->putJson("/api/v1/sales-orders/{$order['id']}", ['remarks' => 'nope'])
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A sales order can only be edited while in draft status.');

        $this->deleteJson("/api/v1/sales-orders/{$order['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A sales order can only be deleted while in draft status.');
    }

    public function test_confirmed_order_can_be_cancelled(): void
    {
        $order = $this->postJson('/api/v1/sales-orders', [
            'party_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [$this->orderLine()],
        ])->json('data');

        $this->postJson("/api/v1/sales-orders/{$order['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/sales-orders/{$order['id']}/cancel", ['reason' => 'customer backed out'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');
    }
}

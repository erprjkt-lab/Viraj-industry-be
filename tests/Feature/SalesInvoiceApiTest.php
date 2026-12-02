<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\StockMovement;
use App\Models\Uom;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesInvoiceApiTest extends TestCase
{
    use DatabaseTransactions;

    protected PartyMaster $customer;
    protected Uom $uom;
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

        $this->location = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Warehouse',
            'is_active' => true,
        ]);
    }

    protected function makeItem(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Bracket',
            'uom_id' => $this->uom->id,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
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

    protected function balance(ItemMaster $item): string
    {
        return app(StockService::class)->getBalance($item->id, $this->location->id, 'GENERAL', 'NA', 'NA');
    }

    protected function directInvoicePayload(ItemMaster $item, float $qty = 5, float $rate = 500): array
    {
        return [
            'party_id' => $this->customer->id,
            'invoice_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'uom_id' => $this->uom->id,
                'rate' => $rate,
                'tax_percent' => 18,
                'stocks' => [
                    ['location_id' => $this->location->id, 'qty' => $qty],
                ],
            ]],
        ];
    }

    protected function createDispatchedChallan(ItemMaster $item, float $qty = 10): array
    {
        return $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'uom_id' => $this->uom->id,
                'rate' => 500,
                'tax_percent' => 18,
                'stocks' => [
                    ['location_id' => $this->location->id, 'qty' => $qty],
                ],
            ]],
        ])->assertStatus(201)->json('data');
    }

    public function test_direct_invoice_performs_stock_out(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);

        $response = $this->postJson('/api/v1/sales-invoices', $this->directInvoicePayload($item, 5));

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.items.0.tax_amount', '450.0000')
            ->assertJsonPath('data.items.0.line_total', '2950.0000');

        $this->assertEquals('15.000', $this->balance($item));
    }

    public function test_invoice_from_challan_has_no_stock_effect_and_increments_billed_qty(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);

        $challan = $this->createDispatchedChallan($item, 10);
        $balanceAfterChallan = $this->balance($item);
        $this->assertEquals('10.000', $balanceAfterChallan);

        $response = $this->postJson('/api/v1/sales-invoices/from-challan', [
            'items' => [[
                'delivery_challan_item_id' => $challan['items'][0]['id'],
                'qty' => 4,
            ]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.items.0.qty', '4.0000');

        // Stock is unchanged — the goods already left at challan time.
        $this->assertEquals($balanceAfterChallan, $this->balance($item));

        $challanAfter = $this->getJson("/api/v1/delivery-challans/{$challan['id']}")->json('data');
        $this->assertEquals('4.0000', $challanAfter['items'][0]['billed_qty']);
    }

    public function test_invoice_from_challan_cannot_exceed_unbilled_balance(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);
        $challan = $this->createDispatchedChallan($item, 10);

        $this->postJson('/api/v1/sales-invoices/from-challan', [
            'items' => [[
                'delivery_challan_item_id' => $challan['items'][0]['id'],
                'qty' => 15,
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('errors.qty.0', 'Billed quantity exceeds the unbilled balance on this delivery challan line (10).');
    }

    public function test_posted_invoice_is_immutable(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);

        $invoice = $this->postJson('/api/v1/sales-invoices', $this->directInvoicePayload($item, 5))
            ->assertStatus(201)->json('data');

        $this->postJson("/api/v1/sales-invoices/{$invoice['id']}/post")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'POSTED');

        $this->putJson("/api/v1/sales-invoices/{$invoice['id']}", $this->directInvoicePayload($item, 5))
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A sales invoice can only be edited while in draft status.');

        $this->deleteJson("/api/v1/sales-invoices/{$invoice['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A sales invoice can only be deleted while in draft status.');
    }

    public function test_cancel_direct_invoice_reverses_stock(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);

        $invoice = $this->postJson('/api/v1/sales-invoices', $this->directInvoicePayload($item, 5))
            ->assertStatus(201)->json('data');

        $this->assertEquals('15.000', $this->balance($item));

        $this->postJson("/api/v1/sales-invoices/{$invoice['id']}/post")->assertStatus(200);

        $this->postJson("/api/v1/sales-invoices/{$invoice['id']}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertEquals('20.000', $this->balance($item));
    }

    public function test_cancel_from_challan_invoice_decrements_billed_qty_back(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);
        $challan = $this->createDispatchedChallan($item, 10);

        $invoice = $this->postJson('/api/v1/sales-invoices/from-challan', [
            'items' => [[
                'delivery_challan_item_id' => $challan['items'][0]['id'],
                'qty' => 4,
            ]],
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/sales-invoices/{$invoice['id']}/post")->assertStatus(200);
        $this->postJson("/api/v1/sales-invoices/{$invoice['id']}/cancel")->assertStatus(200);

        $challanAfter = $this->getJson("/api/v1/delivery-challans/{$challan['id']}")->json('data');
        $this->assertEquals('0.0000', $challanAfter['items'][0]['billed_qty']);
    }

    public function test_delete_draft_direct_invoice_reverses_stock(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, 20);

        $invoice = $this->postJson('/api/v1/sales-invoices', $this->directInvoicePayload($item, 5))
            ->assertStatus(201)->json('data');

        $this->assertEquals('15.000', $this->balance($item));

        $this->deleteJson("/api/v1/sales-invoices/{$invoice['id']}")->assertStatus(200);

        $this->assertEquals('20.000', $this->balance($item));
    }
}

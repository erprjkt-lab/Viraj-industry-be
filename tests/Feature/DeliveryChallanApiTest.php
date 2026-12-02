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

class DeliveryChallanApiTest extends TestCase
{
    use DatabaseTransactions;

    protected PartyMaster $customer;
    protected Uom $uom;
    protected Location $locationA;
    protected Location $locationB;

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

        $this->locationA = Location::create([
            'code' => 'WH-A-' . Str::random(6),
            'name' => 'Warehouse A',
            'is_active' => true,
        ]);

        $this->locationB = Location::create([
            'code' => 'WH-B-' . Str::random(6),
            'name' => 'Warehouse B',
            'is_active' => true,
        ]);
    }

    protected function makeItem(bool $batchTracking = false): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Bracket',
            'uom_id' => $this->uom->id,
            'batch_tracking' => $batchTracking,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function seedStock(ItemMaster $item, Location $location, float $qty, string $batchNo = 'GENERAL'): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $item->id,
            'location_id' => $location->id,
            'batch_no' => $batchNo,
            'qty' => $qty,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);
    }

    protected function createAcceptedOrder(ItemMaster $item, float $qty = 10, float $rate = 500): array
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'uom_id' => $this->uom->id,
                'qty' => $qty,
                'rate' => $rate,
                'tax_percent' => 18,
            ]],
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/sales-quotations/{$quotation['id']}/accept")->assertStatus(200);

        $order = $this->postJson("/api/v1/sales-orders/from-quotation/{$quotation['id']}", [])
            ->assertStatus(201)->json('data');

        return $this->postJson("/api/v1/sales-orders/{$order['id']}/approve")->assertStatus(200)->json('data');
    }

    public function test_direct_challan_dispatches_stock_across_multiple_batches_and_locations(): void
    {
        $item = $this->makeItem(batchTracking: true);
        $this->seedStock($item, $this->locationA, 10, 'BATCH-A');
        $this->seedStock($item, $this->locationB, 10, 'BATCH-B');

        $response = $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'uom_id' => $this->uom->id,
                'rate' => 500,
                'tax_percent' => 18,
                'stocks' => [
                    ['location_id' => $this->locationA->id, 'batch_no' => 'BATCH-A', 'qty' => 4],
                    ['location_id' => $this->locationB->id, 'batch_no' => 'BATCH-B', 'qty' => 6],
                ],
            ]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'DISPATCHED')
            ->assertJsonPath('data.items.0.dispatch_qty', '10.0000')
            ->assertJsonCount(2, 'data.items.0.stocks');

        $stockService = app(StockService::class);
        $this->assertEquals('6.000', $stockService->getBalance($item->id, $this->locationA->id, 'BATCH-A', 'NA', 'NA'));
        $this->assertEquals('4.000', $stockService->getBalance($item->id, $this->locationB->id, 'BATCH-B', 'NA', 'NA'));
    }

    public function test_direct_challan_requires_batch_no_when_item_is_batch_tracked(): void
    {
        $item = $this->makeItem(batchTracking: true);
        $this->seedStock($item, $this->locationA, 10, 'BATCH-A');

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'uom_id' => $this->uom->id,
                'rate' => 500,
                'stocks' => [
                    ['location_id' => $this->locationA->id, 'qty' => 4],
                ],
            ]],
        ])->assertStatus(422)->assertJsonPath('errors.batch_no.0', "The batch_no field is required for this item's tracking configuration.");
    }

    public function test_direct_challan_dispatch_fails_on_insufficient_stock(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 3);

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'uom_id' => $this->uom->id,
                'rate' => 500,
                'stocks' => [
                    ['location_id' => $this->locationA->id, 'qty' => 5],
                ],
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('errors.qty.0', 'Insufficient stock balance for this item/location/batch/heat/serial combination.');
    }

    public function test_challan_from_order_cannot_exceed_pending_balance_on_order_line(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 100);
        $order = $this->createAcceptedOrder($item, qty: 10);

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $order['items'][0]['id'],
                'stocks' => [
                    ['location_id' => $this->locationA->id, 'qty' => 15],
                ],
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('errors.stocks.0', 'Dispatched quantity exceeds the pending balance on this order line (10).');
    }

    public function test_single_challan_can_dispatch_against_multiple_sales_orders_and_a_direct_line(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 100);
        $orderOne = $this->createAcceptedOrder($item, qty: 10);
        $orderTwo = $this->createAcceptedOrder($item, qty: 5);

        $response = $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [
                [
                    'sales_order_item_id' => $orderOne['items'][0]['id'],
                    'stocks' => [['location_id' => $this->locationA->id, 'qty' => 10]],
                ],
                [
                    'sales_order_item_id' => $orderTwo['items'][0]['id'],
                    'stocks' => [['location_id' => $this->locationA->id, 'qty' => 5]],
                ],
                [
                    'item_id' => $item->id,
                    'uom_id' => $this->uom->id,
                    'rate' => 500,
                    'stocks' => [['location_id' => $this->locationA->id, 'qty' => 2]],
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.sales_order_id', $orderOne['id'])
            ->assertJsonPath('data.items.1.sales_order_id', $orderTwo['id'])
            ->assertJsonPath('data.items.2.sales_order_id', null);

        $this->getJson("/api/v1/sales-orders/{$orderOne['id']}")->assertJsonPath('data.status', 'CLOSED');
        $this->getJson("/api/v1/sales-orders/{$orderTwo['id']}")->assertJsonPath('data.status', 'CLOSED');
    }

    public function test_challan_rejects_order_line_belonging_to_a_different_customer(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 100);
        $order = $this->createAcceptedOrder($item, qty: 10);

        $otherCustomer = PartyMaster::create([
            'party_code' => 'C-' . Str::random(6),
            'party_name' => 'Other Customer',
            'role' => 'customer',
            'status' => 1,
        ]);

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $otherCustomer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $order['items'][0]['id'],
                'stocks' => [['location_id' => $this->locationA->id, 'qty' => 10]],
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('errors.sales_order_item_id.0', 'This sales order line belongs to a different customer than the challan.');
    }

    public function test_partial_dispatch_leaves_order_confirmed_full_dispatch_closes_it(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 100);
        $order = $this->createAcceptedOrder($item, qty: 10);
        $orderItemId = $order['items'][0]['id'];

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $orderItemId,
                'stocks' => [['location_id' => $this->locationA->id, 'qty' => 6]],
            ]],
        ])->assertStatus(201);

        $this->getJson("/api/v1/sales-orders/{$order['id']}")
            ->assertJsonPath('data.status', 'CONFIRMED');

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $orderItemId,
                'stocks' => [['location_id' => $this->locationA->id, 'qty' => 4]],
            ]],
        ])->assertStatus(201);

        $this->getJson("/api/v1/sales-orders/{$order['id']}")
            ->assertJsonPath('data.status', 'CLOSED');
    }

    public function test_cancel_reverses_stock_and_reopens_closed_order(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 100);
        $order = $this->createAcceptedOrder($item, qty: 10);

        $challan = $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $order['items'][0]['id'],
                'stocks' => [['location_id' => $this->locationA->id, 'qty' => 10]],
            ]],
        ])->assertStatus(201)->json('data');

        $this->getJson("/api/v1/sales-orders/{$order['id']}")->assertJsonPath('data.status', 'CLOSED');

        $this->postJson("/api/v1/delivery-challans/{$challan['id']}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->getJson("/api/v1/sales-orders/{$order['id']}")->assertJsonPath('data.status', 'CONFIRMED');

        $balance = app(StockService::class)->getBalance($item->id, $this->locationA->id, 'GENERAL', 'NA', 'NA');
        $this->assertEquals('100.000', $balance);
    }

    public function test_cancel_blocked_once_challan_line_has_been_billed(): void
    {
        $item = $this->makeItem();
        $this->seedStock($item, $this->locationA, 100);
        $order = $this->createAcceptedOrder($item, qty: 10);

        $challan = $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $order['items'][0]['id'],
                'stocks' => [['location_id' => $this->locationA->id, 'qty' => 10]],
            ]],
        ])->assertStatus(201)->json('data');

        $this->postJson('/api/v1/sales-invoices/from-challan', [
            'items' => [[
                'delivery_challan_item_id' => $challan['items'][0]['id'],
                'qty' => 4,
            ]],
        ])->assertStatus(201);

        $this->postJson("/api/v1/delivery-challans/{$challan['id']}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This delivery challan has already been billed and cannot be cancelled.');
    }
}

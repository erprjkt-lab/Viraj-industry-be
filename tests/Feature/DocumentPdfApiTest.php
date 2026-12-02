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

class DocumentPdfApiTest extends TestCase
{
    use DatabaseTransactions;

    protected PartyMaster $customer;
    protected Uom $uom;
    protected Location $location;
    protected ItemMaster $item;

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
            'party_name' => 'PDF Test Customer',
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
            'name' => 'PDF Test Warehouse',
            'is_active' => true,
        ]);

        $this->item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'PDF Test Bracket',
            'uom_id' => $this->uom->id,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function assertPdfResponse($response): void
    {
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_sales_quotation_pdf_downloads(): void
    {
        $quotation = $this->postJson('/api/v1/sales-quotations', [
            'party_id' => $this->customer->id,
            'quotation_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $this->item->id,
                'uom_id' => $this->uom->id,
                'qty' => 10,
                'rate' => 500,
                'tax_percent' => 18,
            ]],
        ])->assertStatus(201)->json('data');

        $this->assertPdfResponse($this->get("/api/v1/sales-quotations/{$quotation['id']}/pdf"));
    }

    public function test_sales_order_pdf_downloads(): void
    {
        $order = $this->postJson('/api/v1/sales-orders', [
            'party_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $this->item->id,
                'uom_id' => $this->uom->id,
                'qty' => 10,
                'rate' => 500,
                'tax_percent' => 18,
            ]],
        ])->assertStatus(201)->json('data');

        $this->assertPdfResponse($this->get("/api/v1/sales-orders/{$order['id']}/pdf"));
    }

    public function test_delivery_challan_pdf_downloads(): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $this->item->id,
            'location_id' => $this->location->id,
            'qty' => 10,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $challan = $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'vehicle_no' => 'MH-12-AB-1234',
            'items' => [[
                'item_id' => $this->item->id,
                'uom_id' => $this->uom->id,
                'rate' => 500,
                'tax_percent' => 18,
                'stocks' => [['location_id' => $this->location->id, 'qty' => 10]],
            ]],
        ])->assertStatus(201)->json('data');

        $this->assertPdfResponse($this->get("/api/v1/delivery-challans/{$challan['id']}/pdf"));
    }

    public function test_sales_invoice_pdf_downloads(): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $this->item->id,
            'location_id' => $this->location->id,
            'qty' => 10,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $invoice = $this->postJson('/api/v1/sales-invoices', [
            'party_id' => $this->customer->id,
            'invoice_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $this->item->id,
                'uom_id' => $this->uom->id,
                'rate' => 500,
                'tax_percent' => 18,
                'stocks' => [['location_id' => $this->location->id, 'qty' => 10]],
            ]],
        ])->assertStatus(201)->json('data');

        $this->assertPdfResponse($this->get("/api/v1/sales-invoices/{$invoice['id']}/pdf"));
    }
}

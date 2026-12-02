<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Shift;
use App\Models\Uom;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Chains every module together end to end, the way a real order actually
// flows through the ERP: Purchase (GRN) -> Stock -> Production (job card
// route + material issue + process log) -> Stock -> Sales (enquiry ->
// quotation -> order -> delivery challan -> invoice) -> Stock again. Each
// module has its own isolated feature tests already; this one exists only
// to catch breakage at the seams between them (a shared StockService call,
// a status transition one module depends on another to have set, etc).
class EndToEndErpFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected PartyMaster $supplier;
    protected PartyMaster $customer;
    protected Uom $uom;
    protected Location $rmStore;
    protected Location $fgStore;
    protected Employee $operator;
    protected Shift $shift;
    protected ItemMaster $rm;
    protected ItemMaster $fg;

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

        $this->supplier = PartyMaster::create([
            'party_code' => 'SUP-' . Str::random(8),
            'party_name' => 'E2E Supplier',
            'role' => 'supplier',
            'status' => 1,
        ]);

        $this->customer = PartyMaster::create([
            'party_code' => 'CUS-' . Str::random(8),
            'party_name' => 'E2E Customer',
            'role' => 'customer',
            'status' => 1,
        ]);

        $this->uom = Uom::create([
            'name' => 'Numbers',
            'code' => 'NOS-' . Str::random(6),
            'status' => 1,
        ]);

        $this->rmStore = Location::create([
            'code' => 'RM-' . Str::random(6),
            'name' => 'RM Store',
            'is_active' => true,
        ]);

        $this->fgStore = Location::create([
            'code' => 'FG-' . Str::random(6),
            'name' => 'FG Store',
            'is_active' => true,
        ]);

        $this->operator = Employee::create([
            'name' => 'Operator',
            'email' => 'op-' . Str::random(10) . '@example.com',
            'username' => 'op-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        $this->shift = Shift::create([
            'shift_name' => 'Day ' . Str::random(6),
            'shift_start' => '09:00:00',
            'shift_end' => '18:00:00',
            'lunch_start' => '13:00:00',
            'lunch_end' => '13:30:00',
        ]);

        $this->rm = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'E2E Raw Material',
            'uom_id' => $this->uom->id,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $this->fg = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'E2E Finished Bracket',
            'uom_id' => $this->uom->id,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        ItemBom::create([
            'item_id' => $this->fg->id,
            'component_item_id' => $this->rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);
    }

    protected function procureRawMaterial(float $orderedQty, float $receivedQty): PurchaseOrderItem
    {
        $po = PurchaseOrder::create([
            'po_number' => 'PO-' . Str::random(8),
            'po_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'status' => PurchaseOrder::STATUS_PENDING_APPROVAL,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'item_id' => $this->rm->id,
            'ordered_qty' => $orderedQty,
            'uom_id' => $this->uom->id,
            'rate' => 100,
        ]);

        $grn = $this->postJson('/api/v1/grn', [
            'supplier_id' => $this->supplier->id,
            'grn_date' => now()->toDateString(),
            'items' => [[
                'po_item_id' => $poItem->id,
                'item_id' => $this->rm->id,
                'received_qty' => $receivedQty,
                'location_id' => $this->rmStore->id,
            ]],
        ])->assertStatus(201)->json('data');

        $grnItemId = $grn['items'][0]['id'];
        $iirProcess = $this->postJson('/api/v1/processes', [
            'process_name' => 'E2E IIR Check ' . Str::random(8),
        ])->json('data.id');
        $iirParameterId = $this->postJson("/api/v1/items/{$this->rm->id}/inspection-parameters", [
            'process_id' => $iirProcess,
            'param_type' => 1,
            'parameter' => 'Visual Check',
            'specification' => 'OK',
        ])->json('data.id');
        $iirReport = $this->postJson("/api/v1/grn-items/{$grnItemId}/iir-reports", [
            'readings' => [
                ['parameter_id' => $iirParameterId, 'measured_value' => 1],
            ],
        ])->assertStatus(201)->json('data');
        $this->postJson("/api/v1/inspection-reports/{$iirReport['id']}/approve")->assertStatus(200);

        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", [
            'accepted_qty' => $receivedQty,
        ])->assertStatus(200)->assertJsonPath('data.line_status', 3); // STOCK_POSTED

        $this->assertEquals(3, \App\Models\Grn::find($grn['id'])->status); // COMPLETED

        return $poItem;
    }

    protected function produceFinishedGoods(float $qty): array
    {
        $process = $this->postJson('/api/v1/processes', [
            'process_name' => 'E2E Packing ' . Str::random(8),
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/items/{$this->fg->id}/process-route", [
            'steps' => [['process_id' => $process]],
        ])->assertStatus(201);

        $jobCard = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $this->fg->id,
            'ordered_qty' => $qty,
            'output_location_id' => $this->fgStore->id,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $this->rm->id,
            'batches' => [['store_location_id' => $this->rmStore->id, 'issued_qty' => $qty]],
        ])->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/process-logs", [
            'process_id' => $process,
            'performed_by_type' => 1,
            'processor_employee_id' => $this->operator->id,
            'operator_id' => $this->operator->id,
            'shift_id' => $this->shift->id,
            'ok_qty' => $qty,
        ])->assertStatus(201);

        return $jobCard;
    }

    protected function createApprovedSalesOrder(float $qty, float $rate): array
    {
        $enquiry = $this->postJson('/api/v1/sales-enquiries', [
            'enquiry_date' => now()->toDateString(),
            'party_id' => $this->customer->id,
            'items' => [
                ['item_id' => $this->fg->id, 'uom_id' => $this->uom->id, 'qty' => $qty],
            ],
        ])->assertStatus(201)->json('data');

        $quotation = $this->postJson("/api/v1/sales-quotations/from-enquiry/{$enquiry['id']}", [
            'quotation_date' => now()->toDateString(),
            'items' => [[
                'sales_enquiry_item_id' => $enquiry['items'][0]['id'],
                'item_id' => $this->fg->id,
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

    public function test_purchase_to_production_to_sales_flow_is_correctly_interconnected(): void
    {
        $stockService = app(StockService::class);
        $qty = 20;
        $rate = 1000;

        // 1. Procurement: PO -> GRN -> QC accept posts RM stock.
        $poItem = $this->procureRawMaterial(orderedQty: 50, receivedQty: 50);
        $this->assertEquals(50, PurchaseOrderItem::find($poItem->id)->received_qty);
        $this->assertEquals('50.000', $stockService->getBalance($this->rm->id, $this->rmStore->id, 'GENERAL', 'NA', 'NA'));

        // 2. Production: route + material issue (consumes RM stock) + process log (posts FG stock).
        $jobCard = $this->produceFinishedGoods($qty);

        $this->assertEquals('30.000', $stockService->getBalance($this->rm->id, $this->rmStore->id, 'GENERAL', 'NA', 'NA'));
        $this->assertEquals('20.000', $stockService->getBalance($this->fg->id, $this->fgStore->id, 'GENERAL', 'NA', 'NA'));

        $receipts = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/production-receipts")->json('data');
        $this->assertCount(1, $receipts);
        $this->assertEquals('20.000', $receipts[0]['received_qty']);

        // 3. Sales: enquiry -> quotation -> order, all against the FG item just produced.
        $order = $this->createApprovedSalesOrder($qty, $rate);
        $this->assertEquals('CONFIRMED', $order['status']);

        // 4. Dispatch: delivery challan draws down the FG stock production just posted.
        $challan = $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $order['items'][0]['id'],
                'stocks' => [['location_id' => $this->fgStore->id, 'qty' => $qty]],
            ]],
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'DISPATCHED')
            ->assertJsonPath('data.items.0.sales_order_id', $order['id'])
            ->json('data');

        $this->assertEquals('0.000', $stockService->getBalance($this->fg->id, $this->fgStore->id, 'GENERAL', 'NA', 'NA'));

        $this->getJson("/api/v1/sales-orders/{$order['id']}")
            ->assertJsonPath('data.status', 'CLOSED');

        // 5. Billing: invoice off the challan line, no further stock effect, then post.
        $invoice = $this->postJson('/api/v1/sales-invoices/from-challan', [
            'items' => [[
                'delivery_challan_item_id' => $challan['items'][0]['id'],
                'qty' => $qty,
            ]],
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.net_amount', '23600.0000')
            ->json('data');

        $this->postJson("/api/v1/sales-invoices/{$invoice['id']}/post")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'POSTED');

        // Stock didn't move a second time for the invoice — still zero.
        $this->assertEquals('0.000', $stockService->getBalance($this->fg->id, $this->fgStore->id, 'GENERAL', 'NA', 'NA'));

        $challanItem = \App\Models\DeliveryChallanItem::find($challan['items'][0]['id']);
        $this->assertEquals('20.0000', $challanItem->billed_qty);
    }

    public function test_dispatch_cannot_exceed_what_production_actually_posted(): void
    {
        $this->procureRawMaterial(orderedQty: 50, receivedQty: 50);
        $this->produceFinishedGoods(qty: 20);
        // Customer ordered 30, but production only ever posted 20 units of
        // FG stock — so a 25-unit dispatch request is within the order's
        // pending balance (would pass that check) but must still be
        // rejected by the shared StockService balance check.
        $order = $this->createApprovedSalesOrder(qty: 30, rate: 1000);

        $this->postJson('/api/v1/delivery-challans', [
            'party_id' => $this->customer->id,
            'challan_date' => now()->toDateString(),
            'items' => [[
                'sales_order_item_id' => $order['items'][0]['id'],
                'stocks' => [['location_id' => $this->fgStore->id, 'qty' => 25]],
            ]],
        ])->assertStatus(422);

        $this->getJson("/api/v1/sales-orders/{$order['id']}")
            ->assertJsonPath('data.status', 'CONFIRMED');
    }
}

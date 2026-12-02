<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\PartyMaster;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GrnApiTest extends TestCase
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
            'code' => 'GRN-LOC-' . Str::random(8),
            'name' => 'GRN Test Location',
        ]);
    }

    protected function createSupplier(): PartyMaster
    {
        return PartyMaster::create([
            'party_code' => 'SUP-' . Str::random(8),
            'party_name' => 'Test Supplier',
            'role' => 'supplier',
            'status' => 1,
        ]);
    }

    protected function createPoLine(PartyMaster $supplier, array $itemOverrides = [], float $orderedQty = 100): array
    {
        $item = ItemMaster::create(array_merge([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $itemOverrides));

        $po = PurchaseOrder::create([
            'po_number' => 'PO-' . Str::random(8),
            'po_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'status' => PurchaseOrder::STATUS_PENDING_APPROVAL,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'item_id' => $item->id,
            'ordered_qty' => $orderedQty,
            'uom_id' => 1,
            'rate' => 100,
        ]);

        return [$item, $po, $poItem];
    }

    protected function grnPayload(PartyMaster $supplier, array $items): array
    {
        return [
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'items' => $items,
        ];
    }

    protected function approveIir(int $grnItemId, int $itemId): void
    {
        $processId = $this->postJson('/api/v1/processes', [
            'process_name' => 'IIR Check ' . Str::random(8),
        ])->json('data.id');

        $parameterId = $this->postJson("/api/v1/items/{$itemId}/inspection-parameters", [
            'process_id' => $processId,
            'param_type' => 1,
            'parameter' => 'Visual Check',
            'specification' => 'OK',
        ])->json('data.id');

        $report = $this->postJson("/api/v1/grn-items/{$grnItemId}/iir-reports", [
            'readings' => [
                ['parameter_id' => $parameterId, 'measured_value' => 1],
            ],
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/inspection-reports/{$report['id']}/approve")->assertStatus(200);
    }

    public function test_create_grn_returns_validation_error_for_missing_po_item_or_item_reference(): void
    {
        $supplier = $this->createSupplier();

        $this->postJson('/api/v1/grn', [
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'items' => [[
                'po_item_id' => 999999,
                'item_id' => 999999,
                'received_qty' => 10,
                'location_id' => $this->location->id,
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Validation failed');
    }

    public function test_grn_can_be_updated(): void
    {
        $supplier = $this->createSupplier();
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Update Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $grn = $this->postJson('/api/v1/grn', [
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'remark' => 'Old remark',
            'items' => [[
                'item_id' => $item->id,
                'received_qty' => 5,
                'location_id' => $this->location->id,
            ]],
        ])->json('data');

        $this->putJson("/api/v1/grn/{$grn['id']}", [
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'remark' => 'Updated remark',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.remark', 'Updated remark');
    }

    public function test_grn_can_be_deleted(): void
    {
        $supplier = $this->createSupplier();
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Delete Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $grn = $this->postJson('/api/v1/grn', [
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'remark' => 'Delete remark',
            'items' => [[
                'item_id' => $item->id,
                'received_qty' => 3,
                'location_id' => $this->location->id,
            ]],
        ])->json('data');

        $this->deleteJson("/api/v1/grn/{$grn['id']}")->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertSoftDeleted('grn', ['id' => $grn['id']]);
    }

    public function test_create_grn_without_purchase_order_is_allowed(): void
    {
        $supplier = $this->createSupplier();
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Direct Receive Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $response = $this->postJson('/api/v1/grn', [
            'supplier_id' => $supplier->id,
            'grn_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'received_qty' => 5,
                'location_id' => $this->location->id,
            ]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.items.0.item_id', $item->id)
            ->assertJsonPath('data.items.0.po_item_id', null);
    }

    public function test_creates_grn_for_non_tracked_item_with_zero_stock_effect(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $response = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 50,
            'location_id' => $this->location->id,
        ]]))->assertStatus(201);

        $response->assertJsonPath('data.status', 2); // QC_PENDING
        $response->assertJsonPath('data.items.0.batch_no', 'GENERAL');
        $response->assertJsonPath('data.items.0.heat_no', 'NA');
        $response->assertJsonPath('data.items.0.serial_no', 'NA');
        $response->assertJsonPath('data.items.0.line_status', 0); // RECEIVED_BLOCKED

        $this->assertEquals(50, PurchaseOrderItem::find($poItem->id)->received_qty);
        $this->assertEquals(0, ItemStock::where('item_id', $item->id)->count());
    }

    public function test_batch_and_heat_tracked_item_requires_batch_and_heat_no(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier, ['batch_tracking' => true, 'heat_tracking' => true]);

        $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 20,
            'location_id' => $this->location->id,
        ]]))->assertStatus(422);

        $response = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 20,
            'batch_no' => 'B-001',
            'heat_no' => 'H-001',
            'location_id' => $this->location->id,
        ]]))->assertStatus(201);

        $response->assertJsonPath('data.items.0.batch_no', 'B-001');
        $response->assertJsonPath('data.items.0.heat_no', 'H-001');
    }

    public function test_serial_tracked_item_auto_splits_into_one_row_per_unit(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier, ['serial_tracking' => true]);

        $response = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 3,
            'serial_numbers' => ['SN-01', 'SN-02', 'SN-03'],
            'location_id' => $this->location->id,
        ]]))->assertStatus(201);

        $response->assertJsonCount(3, 'data.items');
        $serials = collect($response->json('data.items'))->pluck('serial_no')->sort()->values();
        $this->assertEquals(['SN-01', 'SN-02', 'SN-03'], $serials->all());
        $this->assertEquals(3, PurchaseOrderItem::find($poItem->id)->received_qty);
    }

    public function test_qc_rejected_for_raw_material_without_an_approved_iir(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 50,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $grnItemId = $grn['items'][0]['id'];

        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", [
            'accepted_qty' => 50,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.grn_item_id.0',
                'An approved Incoming Inspection Report (IIR) is required for this raw material line before QC can be saved.'
            );
    }

    public function test_qc_allowed_for_non_raw_material_without_an_iir(): void
    {
        $supplier = $this->createSupplier();
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_CONSUMABLE,
            'item_code' => 'CN-' . Str::random(8),
            'item_name' => 'Test Consumable',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $this->patchJson("/api/v1/grn-items/{$grn['items'][0]['id']}/qc", [
            'accepted_qty' => 10,
        ])->assertStatus(200);
    }

    public function test_qc_accept_posts_stock_to_the_lines_location(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 50,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $grnItemId = $grn['items'][0]['id'];
        $this->approveIir($grnItemId, $item->id);

        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", [
            'accepted_qty' => 50,
        ])->assertStatus(200)
            ->assertJsonPath('data.line_status', 3); // STOCK_POSTED

        $stock = ItemStock::where('item_id', $item->id)->where('location_id', $this->location->id)->first();
        $this->assertNotNull($stock);
        $this->assertEquals(50, $stock->qty);

        $this->assertEquals(3, \App\Models\Grn::find($grn['id'])->status); // COMPLETED
    }

    public function test_two_grns_same_batch_heat_combine_into_one_balance_row(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier, ['batch_tracking' => true, 'heat_tracking' => true], 200);

        foreach ([30, 20] as $qty) {
            $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
                'po_item_id' => $poItem->id,
                'item_id' => $item->id,
                'received_qty' => $qty,
                'batch_no' => 'SAME-BATCH',
                'heat_no' => 'SAME-HEAT',
                'location_id' => $this->location->id,
            ]]))->assertStatus(201)->json('data');

            $this->approveIir($grn['items'][0]['id'], $item->id);

            $this->patchJson("/api/v1/grn-items/{$grn['items'][0]['id']}/qc", [
                'accepted_qty' => $qty,
            ])->assertStatus(200);
        }

        $stocks = ItemStock::where('item_id', $item->id)->where('batch_no', 'SAME-BATCH')->get();
        $this->assertCount(1, $stocks);
        $this->assertEquals(50, $stocks->first()->qty);
    }

    public function test_short_qty_is_recorded_without_any_stock_effect(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 40,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $grnItemId = $grn['items'][0]['id'];
        $this->approveIir($grnItemId, $item->id);

        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", [
            'accepted_qty' => 0,
            'short_qty' => 40,
        ])->assertStatus(200)
            ->assertJsonPath('data.line_status', 2); // QC_DONE, not STOCK_POSTED

        $this->assertEquals(0, ItemStock::where('item_id', $item->id)->count());
    }

    public function test_qc_total_must_match_received_qty(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $grnItemId = $grn['items'][0]['id'];
        $this->approveIir($grnItemId, $item->id);

        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", [
            'accepted_qty' => 2,
            'rejected_qty' => 1,
            'short_qty' => 0,
        ])->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Validation failed');
    }

    public function test_cancel_before_qc_has_no_stock_effect_and_reverts_po_received_qty(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 50,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $this->assertEquals(50, PurchaseOrderItem::find($poItem->id)->received_qty);

        $this->postJson("/api/v1/grn/{$grn['id']}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 4); // CANCELLED

        $this->assertEquals(0, PurchaseOrderItem::find($poItem->id)->received_qty);
        $this->assertEquals(0, ItemStock::where('item_id', $item->id)->count());
    }

    public function test_cancel_after_qc_reverses_stock_and_reverts_po_received_qty(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 50,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $this->approveIir($grn['items'][0]['id'], $item->id);

        $this->patchJson("/api/v1/grn-items/{$grn['items'][0]['id']}/qc", [
            'accepted_qty' => 50,
        ])->assertStatus(200);

        $this->assertEquals(50, ItemStock::where('item_id', $item->id)->first()->qty);

        $this->postJson("/api/v1/grn/{$grn['id']}/cancel")->assertStatus(200);

        $this->assertEquals(0, PurchaseOrderItem::find($poItem->id)->received_qty);
        $this->assertEquals(0, ItemStock::where('item_id', $item->id)->first()->qty);
    }

    public function test_po_over_receipt_is_rejected(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier, [], 30);

        $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 50,
            'location_id' => $this->location->id,
        ]]))->assertStatus(422);
    }

    public function test_po_item_edit_is_blocked_once_received_qty_greater_than_zero(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]]))->assertStatus(201);

        $this->putJson("/api/v1/purchase-orders/{$po->id}", [
            'items' => [[
                'item_id' => $item->id,
                'ordered_qty' => 999,
                'uom_id' => 1,
                'rate' => 100,
            ]],
        ])->assertStatus(422);
    }

    public function test_grn_line_rejected_when_item_id_does_not_match_po_item(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);
        $otherItem = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Other Item',
        ]);

        $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $otherItem->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]]))->assertStatus(422);
    }

    public function test_qc_result_cannot_be_saved_twice_for_the_same_line(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $grnItemId = $grn['items'][0]['id'];
        $this->approveIir($grnItemId, $item->id);

        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", ['accepted_qty' => 10])->assertStatus(200);
        $this->patchJson("/api/v1/grn-items/{$grnItemId}/qc", ['accepted_qty' => 10])->assertStatus(422);
    }

    public function test_downstream_reference_guard_hook_allows_cancel_when_nothing_references_the_line(): void
    {
        // No downstream module exists yet, so cancellation should always succeed today;
        // this pins the current no-op behavior so a future guard implementation is caught here.
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 10,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $this->postJson("/api/v1/grn/{$grn['id']}/cancel")->assertStatus(200);
    }

    public function test_stock_balance_endpoint_returns_grouped_by_location(): void
    {
        $supplier = $this->createSupplier();
        [$item, $po, $poItem] = $this->createPoLine($supplier);

        $grn = $this->postJson('/api/v1/grn', $this->grnPayload($supplier, [[
            'po_item_id' => $poItem->id,
            'item_id' => $item->id,
            'received_qty' => 25,
            'location_id' => $this->location->id,
        ]]))->json('data');

        $this->approveIir($grn['items'][0]['id'], $item->id);

        $this->patchJson("/api/v1/grn-items/{$grn['items'][0]['id']}/qc", ['accepted_qty' => 25])->assertStatus(200);

        $this->getJson("/api/v1/stock/balance?item_id={$item->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.qty', '25.000');

        $this->getJson("/api/v1/stock/balance?item_id={$item->id}&location_id={$this->location->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.balance', '25.000');
    }
}

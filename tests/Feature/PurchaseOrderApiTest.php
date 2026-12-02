<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PurchaseOrderApiTest extends TestCase
{
    use DatabaseTransactions;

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

    protected function createItem(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function createOrder(PartyMaster $supplier, ItemMaster $item): array
    {
        return $this->postJson('/api/v1/purchase-orders', [
            'po_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                ['item_id' => $item->id, 'ordered_qty' => 100, 'uom_id' => 1, 'rate' => 250],
            ],
        ])->assertStatus(201)->json('data');
    }

    public function test_order_is_created_directly_pending_approval_with_no_draft_step(): void
    {
        $supplier = $this->createSupplier();
        $item = $this->createItem();

        $order = $this->createOrder($supplier, $item);

        $this->assertEquals('PENDING_APPROVAL', $order['status']);
        $this->assertNotEmpty($order['po_number']);
        $this->assertNull($order['approved_by']);
    }

    public function test_pending_approval_order_can_be_edited_and_deleted(): void
    {
        $supplier = $this->createSupplier();
        $item = $this->createItem();
        $order = $this->createOrder($supplier, $item);

        $this->putJson("/api/v1/purchase-orders/{$order['id']}", [
            'remarks' => 'Updated while pending approval',
        ])->assertStatus(200)
            ->assertJsonPath('data.remarks', 'Updated while pending approval');

        $this->deleteJson("/api/v1/purchase-orders/{$order['id']}")->assertStatus(200);
    }

    public function test_approve_sets_status_and_approver_then_blocks_further_edits(): void
    {
        $supplier = $this->createSupplier();
        $item = $this->createItem();
        $order = $this->createOrder($supplier, $item);

        $this->postJson("/api/v1/purchase-orders/{$order['id']}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.approved_by', fn ($value) => $value !== null);

        $this->putJson("/api/v1/purchase-orders/{$order['id']}", [
            'remarks' => 'Should not be allowed',
        ])->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A purchase order can only be edited while pending approval.');

        $this->deleteJson("/api/v1/purchase-orders/{$order['id']}")->assertStatus(422);
    }

    public function test_approve_rejects_an_already_approved_order(): void
    {
        $supplier = $this->createSupplier();
        $item = $this->createItem();
        $order = $this->createOrder($supplier, $item);

        $this->postJson("/api/v1/purchase-orders/{$order['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/purchase-orders/{$order['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a pending-approval purchase order can be approved.');
    }

    public function test_pending_only_filter_on_order_items_shows_only_approved_lines_with_outstanding_qty(): void
    {
        $supplier = $this->createSupplier();
        $item = $this->createItem();

        // Still PENDING_APPROVAL — must never show up as "pending for GRN" since it isn't approved yet.
        $unapproved = $this->createOrder($supplier, $item);

        // Approved but fully received — nothing left to receive, must be excluded.
        $fullyReceived = $this->createOrder($supplier, $item);
        $this->postJson("/api/v1/purchase-orders/{$fullyReceived['id']}/approve")->assertStatus(200);
        \App\Models\PurchaseOrderItem::where('purchase_order_id', $fullyReceived['id'])
            ->update(['received_qty' => 100]);

        // Approved with qty still outstanding — this is the one that should show up.
        $outstanding = $this->createOrder($supplier, $item);
        $this->postJson("/api/v1/purchase-orders/{$outstanding['id']}/approve")->assertStatus(200);

        $response = $this->getJson('/api/v1/purchase-order-items?pending_only=1')->assertStatus(200);
        $poIds = collect($response->json('data'))->pluck('purchase_order_id');

        $this->assertNotContains($unapproved['id'], $poIds);
        $this->assertNotContains($fullyReceived['id'], $poIds);
        $this->assertContains($outstanding['id'], $poIds);
    }
}

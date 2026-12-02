<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SupplierQuotationApiTest extends TestCase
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

    protected function createSupplier(string $label = 'Test Supplier'): PartyMaster
    {
        return PartyMaster::create([
            'party_code' => 'SUP-' . Str::random(8),
            'party_name' => $label,
            'role' => 'supplier',
            'status' => 1,
        ]);
    }

    protected function createItem(string $label = 'Test Item'): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => $label,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function createEnquiry(ItemMaster $item, PartyMaster $supplier, float $qty = 100): array
    {
        return $this->postJson('/api/v1/purchase-enquiries', [
            'enquiry_date' => now()->toDateString(),
            'supplier_ids' => [$supplier->id],
            'items' => [
                ['item_id' => $item->id, 'required_qty' => $qty, 'uom_id' => 1],
            ],
        ])->assertStatus(201)->json('data');
    }

    public function test_recording_a_second_quotation_for_the_same_supplier_is_rejected(): void
    {
        $item = $this->createItem();
        $supplier = $this->createSupplier();
        $enquiry = $this->createEnquiry($item, $supplier);
        $enqItem = $enquiry['items'][0];
        $enqSupplier = $enquiry['suppliers'][0];

        $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplier['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 50],
            ],
        ])->assertStatus(201);

        $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplier['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 45],
            ],
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.purchase_enquiry_supplier_id.0',
                'A quotation has already been recorded for this supplier on this enquiry. Use update instead of recording a new one.'
            );
    }

    public function test_purchase_order_is_created_from_the_selected_quotation_even_after_a_revision(): void
    {
        $item = $this->createItem();
        $supplier = $this->createSupplier();
        $enquiry = $this->createEnquiry($item, $supplier);
        $enqItem = $enquiry['items'][0];
        $enqSupplier = $enquiry['suppliers'][0];

        $quotation = $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplier['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 50],
            ],
        ])->assertStatus(201)->json('data');

        // Revise via update (the only allowed correction path once a quotation exists).
        $this->putJson("/api/v1/quotations/{$quotation['id']}", [
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 45],
            ],
        ])->assertStatus(200);

        $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/select-supplier", [
            'supplier_id' => $supplier->id,
            'quotation_id' => $quotation['id'],
        ])->assertStatus(200);

        $po = $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/create-purchase-order", [])
            ->assertStatus(201);

        // Must reflect the revised rate (45), not the original (50).
        $po->assertJsonPath('data.items.0.rate', '45.0000');
    }

    public function test_quotation_item_without_a_matching_enquiry_line_is_rejected(): void
    {
        $item = $this->createItem();
        $unrelatedItem = $this->createItem('Unrelated Item');
        $supplier = $this->createSupplier();
        $enquiry = $this->createEnquiry($item, $supplier);
        $enqSupplier = $enquiry['suppliers'][0];

        $resp = $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplier['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $unrelatedItem->id, 'quoted_qty' => 10, 'uom_id' => 1, 'rate' => 5],
            ],
        ]);
        $resp->assertStatus(422);
        $this->assertEquals(
            'The items.0.purchase_enquiry_item_id field is required.',
            $resp->json('errors')['items.0.purchase_enquiry_item_id'][0]
        );
    }

    public function test_quotation_item_citing_another_enquirys_line_is_rejected(): void
    {
        $item = $this->createItem();
        $unrelatedItem = $this->createItem('Unrelated Item');
        $supplier = $this->createSupplier();
        $enquiry = $this->createEnquiry($item, $supplier);
        $enqSupplier = $enquiry['suppliers'][0];

        $otherEnquiry = $this->createEnquiry($unrelatedItem, $supplier, 10);
        $otherEnqItemId = $otherEnquiry['items'][0]['id'];

        $resp = $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplier['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['purchase_enquiry_item_id' => $otherEnqItemId, 'item_id' => $unrelatedItem->id, 'quoted_qty' => 10, 'uom_id' => 1, 'rate' => 5],
            ],
        ]);
        $resp->assertStatus(422);
        $this->assertEquals(
            'This line does not belong to the purchase enquiry being quoted against.',
            $resp->json('errors')['items.0.purchase_enquiry_item_id'][0]
        );
    }

    public function test_updating_only_freight_amount_recomputes_total_amount(): void
    {
        $item = $this->createItem();
        $supplier = $this->createSupplier();
        $enquiry = $this->createEnquiry($item, $supplier);
        $enqItem = $enquiry['items'][0];
        $enqSupplier = $enquiry['suppliers'][0];

        $quotation = $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplier['id'],
            'quotation_date' => now()->toDateString(),
            'freight_amount' => 0,
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 50],
            ],
        ])->assertStatus(201)->json('data');

        $this->assertEquals('5000.0000', $quotation['total_amount']);

        $this->putJson("/api/v1/quotations/{$quotation['id']}", [
            'freight_amount' => 500,
        ])->assertStatus(200)
            ->assertJsonPath('data.freight_amount', '500.0000')
            ->assertJsonPath('data.total_amount', '5500.0000');
    }

    public function test_quotation_supplier_cannot_be_changed_via_update(): void
    {
        $item = $this->createItem();
        $supplierX = $this->createSupplier('Supplier X');
        $supplierY = $this->createSupplier('Supplier Y');

        $enquiry = $this->postJson('/api/v1/purchase-enquiries', [
            'enquiry_date' => now()->toDateString(),
            'supplier_ids' => [$supplierX->id, $supplierY->id],
            'items' => [
                ['item_id' => $item->id, 'required_qty' => 100, 'uom_id' => 1],
            ],
        ])->assertStatus(201)->json('data');

        $enqItem = $enquiry['items'][0];
        $enqSupplierX = collect($enquiry['suppliers'])->firstWhere('supplier_id', $supplierX->id);
        $enqSupplierY = collect($enquiry['suppliers'])->firstWhere('supplier_id', $supplierY->id);

        $quotationX = $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplierX['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 50],
            ],
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/purchase-enquiries/{$enquiry['id']}/quotations", [
            'purchase_enquiry_supplier_id' => $enqSupplierY['id'],
            'quotation_date' => now()->toDateString(),
            'items' => [
                ['purchase_enquiry_item_id' => $enqItem['id'], 'item_id' => $item->id, 'quoted_qty' => 100, 'uom_id' => 1, 'rate' => 60],
            ],
        ])->assertStatus(201);

        $this->putJson("/api/v1/quotations/{$quotationX['id']}", [
            'purchase_enquiry_supplier_id' => $enqSupplierY['id'],
        ])->assertStatus(422)
            ->assertJsonPath('errors.purchase_enquiry_supplier_id.0', 'A quotation\'s supplier cannot be changed after it is recorded.');
    }
}

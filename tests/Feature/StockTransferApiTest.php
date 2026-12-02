<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockTransferApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Location $fromLocation;
    protected Location $toLocation;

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

        $this->fromLocation = Location::create([
            'code' => 'WH-FROM-' . Str::random(6),
            'name' => 'Source Store',
            'is_active' => true,
        ]);

        $this->toLocation = Location::create([
            'code' => 'WH-TO-' . Str::random(6),
            'name' => 'Destination Store',
            'is_active' => true,
        ]);
    }

    protected function createItem(array $overrides = []): ItemMaster
    {
        return ItemMaster::create(array_merge([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $overrides));
    }

    protected function seedStock(ItemMaster $item, Location $location, float $qty, string $batchNo = 'GENERAL'): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $item->id,
            'location_id' => $location->id,
            'batch_no' => $batchNo,
            'heat_no' => 'NA',
            'qty' => $qty,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);
    }

    protected function qtyAt(ItemMaster $item, Location $location): string
    {
        $balance = $this->getJson("/api/v1/stock/balance?item_id={$item->id}")->json('data');

        return collect($balance)->firstWhere('location_id', $location->id)['qty'] ?? '0.000';
    }

    // ── Happy path ──────────────────────────────────────────────────────

    public function test_transfer_moves_qty_from_source_to_destination(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 50);

        $response = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 20]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.qty', '20.000')
            ->assertJsonPath('data.items.0.stock_movement_out_id', fn ($v) => $v !== null)
            ->assertJsonPath('data.items.0.stock_movement_in_id', fn ($v) => $v !== null);

        $this->assertNotEmpty($response->json('data.transfer_number'));
        $this->assertEquals('30.000', $this->qtyAt($item, $this->fromLocation));
        $this->assertEquals('20.000', $this->qtyAt($item, $this->toLocation));
    }

    public function test_multiple_items_in_one_transfer_each_move_independently(): void
    {
        $itemA = $this->createItem();
        $itemB = $this->createItem();
        $this->seedStock($itemA, $this->fromLocation, 10);
        $this->seedStock($itemB, $this->fromLocation, 40);

        $response = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [
                ['item_id' => $itemA->id, 'qty' => 4],
                ['item_id' => $itemB->id, 'qty' => 15],
            ],
        ]);

        $response->assertStatus(201)->assertJsonCount(2, 'data.items');
        $this->assertEquals('4.000', $this->qtyAt($itemA, $this->toLocation));
        $this->assertEquals('15.000', $this->qtyAt($itemB, $this->toLocation));
    }

    // ── Tracking flags ──────────────────────────────────────────────────

    public function test_batch_tracked_item_requires_batch_no(): void
    {
        $item = $this->createItem(['batch_tracking' => true]);
        $this->seedStock($item, $this->fromLocation, 10, 'B-001');

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 5]],
        ])->assertStatus(422)
            ->assertJsonFragment(["The batch_no field is required for this item's tracking configuration."]);
    }

    public function test_heat_tracked_item_requires_heat_no(): void
    {
        $item = $this->createItem(['heat_tracking' => true]);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 5]],
        ])->assertStatus(422)
            ->assertJsonFragment(["The heat_no field is required for this item's tracking configuration."]);
    }

    public function test_serial_tracked_item_requires_serial_no(): void
    {
        $item = $this->createItem(['serial_tracking' => true]);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(422)
            ->assertJsonFragment(["The serial_no field is required for this item's tracking configuration."]);
    }

    // ── Location validation ─────────────────────────────────────────────

    public function test_rejects_same_from_and_to_location(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->fromLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors(['from_location_id']);
    }

    public function test_rejects_nonexistent_locations(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => 999999999,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors(['from_location_id']);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => 999999999,
            'items' => [['item_id' => $item->id, 'qty' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors(['to_location_id']);
    }

    // ── Stock sufficiency ───────────────────────────────────────────────

    public function test_rejects_transfer_exceeding_source_balance(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 5);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 10]],
        ])->assertStatus(422)
            ->assertJsonFragment(['Insufficient stock balance for this item/location/batch/heat/serial combination.']);

        // Nothing should have moved.
        $this->assertEquals('5.000', $this->qtyAt($item, $this->fromLocation));
    }

    public function test_rejects_transfer_with_zero_balance_at_source(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(422);
    }

    // ── Validation / null handling ──────────────────────────────────────

    public function test_transfer_date_is_required(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-transfers', [
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['transfer_date']);
    }

    public function test_future_transfer_date_is_rejected(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 5);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->addDays(3)->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['transfer_date']);
    }

    public function test_items_array_is_required_and_cannot_be_empty(): void
    {
        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_rejects_zero_and_negative_qty(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 10);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 0]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.qty']);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => -3]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.qty']);
    }

    public function test_duplicate_transfer_number_is_rejected_cleanly(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 10);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_number' => 'DUP-001',
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_number' => 'DUP-001',
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['transfer_number']);
    }

    // ── Read endpoints ──────────────────────────────────────────────────

    public function test_show_returns_entry_with_nested_item_and_locations(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 10);

        $created = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 5]],
        ])->json('data');

        $this->getJson("/api/v1/stock-transfers/{$created['id']}")
            ->assertStatus(200)
            ->assertJsonPath('data.from_location.id', $this->fromLocation->id)
            ->assertJsonPath('data.to_location.id', $this->toLocation->id)
            ->assertJsonPath('data.items.0.item.id', $item->id);
    }

    public function test_list_filters_by_item_and_locations(): void
    {
        $itemA = $this->createItem();
        $itemB = $this->createItem();
        $this->seedStock($itemA, $this->fromLocation, 10);
        $this->seedStock($itemB, $this->fromLocation, 10);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $itemA->id, 'qty' => 1]],
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $itemB->id, 'qty' => 1]],
        ])->assertStatus(201);

        $response = $this->getJson("/api/v1/stock-transfers?item_id={$itemA->id}");

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    // ── Delete / reversal correctness ───────────────────────────────────

    public function test_delete_reverses_both_legs(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 20);

        $created = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 8]],
        ])->json('data');

        $this->deleteJson("/api/v1/stock-transfers/{$created['id']}")->assertStatus(200);

        $this->assertEquals('20.000', $this->qtyAt($item, $this->fromLocation));
        $this->assertEquals('0.000', $this->qtyAt($item, $this->toLocation));
    }

    public function test_delete_404s_for_nonexistent_entry(): void
    {
        $this->deleteJson('/api/v1/stock-transfers/999999999')->assertStatus(404);
    }

    public function test_deleted_entry_no_longer_appears_in_list(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 5);

        $created = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 2]],
        ])->json('data');

        $this->deleteJson("/api/v1/stock-transfers/{$created['id']}")->assertStatus(200);

        $this->getJson("/api/v1/stock-transfers?item_id={$item->id}")
            ->assertStatus(200)->assertJsonCount(0, 'data');
    }

    public function test_delete_is_blocked_once_destination_stock_was_already_consumed(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 20);

        $created = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 10]],
        ])->json('data');

        // Consume part of what landed at the destination before trying to reverse.
        $recipient = Employee::create([
            'name' => 'Recipient',
            'email' => 'recipient-' . Str::random(10) . '@example.com',
            'username' => 'recipient-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);

        $this->postJson('/api/v1/stock-issues', [
            'issued_to' => $recipient->id,
            'lines' => [[
                'item_id' => $item->id,
                'store_location_id' => $this->toLocation->id,
                'batch_no' => 'GENERAL',
                'issued_qty' => 4,
            ]],
        ])->assertStatus(201);

        $this->deleteJson("/api/v1/stock-transfers/{$created['id']}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['stock_transfer_id']);

        // Nothing reversed — both locations untouched since the block.
        $this->assertEquals('10.000', $this->qtyAt($item, $this->fromLocation));
        $this->assertEquals('6.000', $this->qtyAt($item, $this->toLocation));
    }

    public function test_delete_succeeds_when_nothing_from_destination_was_consumed(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 20);

        $created = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 10]],
        ])->json('data');

        $this->deleteJson("/api/v1/stock-transfers/{$created['id']}")->assertStatus(200);
    }

    // ── RBAC ────────────────────────────────────────────────────────────

    protected function actingAsNoPermissionUser(): void
    {
        $user = Employee::create([
            'name' => 'No Permission',
            'email' => 'noperm-' . Str::random(10) . '@example.com',
            'username' => 'noperm-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $user->revokePermissionTo($user->getAllPermissions());

        Sanctum::actingAs($user, ['*']);
    }

    public function test_write_permission_is_required_to_create(): void
    {
        $item = $this->createItem();
        $this->actingAsNoPermissionUser();

        $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(403);
    }

    public function test_delete_permission_is_required_to_reverse(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, $this->fromLocation, 5);

        $created = $this->postJson('/api/v1/stock-transfers', [
            'transfer_date' => now()->toDateString(),
            'from_location_id' => $this->fromLocation->id,
            'to_location_id' => $this->toLocation->id,
            'items' => [['item_id' => $item->id, 'qty' => 2]],
        ])->json('data');

        $this->actingAsNoPermissionUser();

        $this->deleteJson("/api/v1/stock-transfers/{$created['id']}")->assertStatus(403);
    }
}

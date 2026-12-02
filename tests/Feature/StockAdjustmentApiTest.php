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

class StockAdjustmentApiTest extends TestCase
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
            'code' => 'WH-' . Str::random(6),
            'name' => 'Store',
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

    protected function seedStock(ItemMaster $item, float $qty, string $batchNo = 'GENERAL'): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $item->id,
            'location_id' => $this->location->id,
            'batch_no' => $batchNo,
            'heat_no' => 'NA',
            'qty' => $qty,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);
    }

    protected function balance(ItemMaster $item): array
    {
        return $this->getJson("/api/v1/stock/balance?item_id={$item->id}")->json('data');
    }

    // ── Create ──────────────────────────────────────────────────────────

    public function test_create_saves_directly_as_pending_approval_with_no_draft_step(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 20);

        $response = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 18]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'PENDING_APPROVAL')
            ->assertJsonPath('data.items.0.system_qty', '20.000')
            ->assertJsonPath('data.items.0.physical_qty', '18.000')
            ->assertJsonPath('data.items.0.variance_qty', '-2.000');

        $this->assertNotEmpty($response->json('data.adjustment_number'));

        // No stock effect yet — create doesn't post anything.
        $this->assertEquals('20.000', collect($this->balance($item))->firstWhere('location_id', $this->location->id)['qty']);
    }

    public function test_reason_defaults_to_physical_count(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 5);

        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 5]],
        ])->assertStatus(201)->assertJsonPath('data.reason', 'PHYSICAL_COUNT');
    }

    public function test_rejects_invalid_reason(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'reason' => 'NOT_A_REAL_REASON',
            'items' => [['item_id' => $item->id, 'physical_qty' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors(['reason']);
    }

    public function test_physical_qty_cannot_be_negative(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => -1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.physical_qty']);
    }

    public function test_physical_qty_zero_is_allowed_full_shrinkage(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 10);

        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 0]],
        ])->assertStatus(201)->assertJsonPath('data.items.0.variance_qty', '-10.000');
    }

    // ── Edit ────────────────────────────────────────────────────────────

    public function test_edit_while_pending_recomputes_variance(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 20);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 18]],
        ])->json('data');

        $response = $this->putJson("/api/v1/stock-adjustments/{$adjustment['id']}", [
            'items' => [['item_id' => $item->id, 'physical_qty' => 15]],
        ]);

        $response->assertStatus(200)->assertJsonPath('data.items.0.variance_qty', '-5.000');
    }

    public function test_edit_can_change_header_fields_without_touching_items(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 10);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 10]],
        ])->json('data');

        $this->putJson("/api/v1/stock-adjustments/{$adjustment['id']}", [
            'remarks' => 'Recount confirmed',
        ])->assertStatus(200)
            ->assertJsonPath('data.remarks', 'Recount confirmed')
            ->assertJsonPath('data.items.0.physical_qty', '10.000');
    }

    public function test_edit_is_blocked_once_approved(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 10);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 10]],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(200);

        $this->putJson("/api/v1/stock-adjustments/{$adjustment['id']}", ['remarks' => 'too late'])
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This action is only allowed while the stock adjustment is pending approval.');
    }

    // ── Delete ──────────────────────────────────────────────────────────

    public function test_delete_while_pending_succeeds(): void
    {
        $item = $this->createItem();

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 5]],
        ])->json('data');

        $this->deleteJson("/api/v1/stock-adjustments/{$adjustment['id']}")->assertStatus(200);
        $this->getJson("/api/v1/stock-adjustments/{$adjustment['id']}")->assertStatus(404);
    }

    public function test_delete_is_blocked_once_approved(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 5);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 5]],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(200);

        $this->deleteJson("/api/v1/stock-adjustments/{$adjustment['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This action is only allowed while the stock adjustment is pending approval.');
    }

    // ── Approve (the only thing that moves stock) ──────────────────────

    public function test_approve_with_positive_variance_increases_stock(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 20);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 25]],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.approved_by', fn ($v) => $v !== null);

        $this->assertEquals('25.000', collect($this->balance($item))->firstWhere('location_id', $this->location->id)['qty']);
    }

    public function test_approve_with_negative_variance_decreases_stock(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 20);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 12]],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(200);

        $this->assertEquals('12.000', collect($this->balance($item))->firstWhere('location_id', $this->location->id)['qty']);
    }

    public function test_approve_with_zero_variance_posts_no_movement(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 20);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 20]],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(200);

        $ledgerBefore = $this->getJson("/api/v1/stock/ledger?item_id={$item->id}&transaction_type=13")->json('data');
        $this->assertEmpty($ledgerBefore);
    }

    public function test_cannot_approve_twice(): void
    {
        $item = $this->createItem();
        $this->seedStock($item, 10);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 8]],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'This action is only allowed while the stock adjustment is pending approval.');
    }

    public function test_approve_posts_multiple_items_independently(): void
    {
        $itemA = $this->createItem();
        $itemB = $this->createItem();
        $this->seedStock($itemA, 10);
        $this->seedStock($itemB, 50);

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [
                ['item_id' => $itemA->id, 'physical_qty' => 12],
                ['item_id' => $itemB->id, 'physical_qty' => 45],
            ],
        ])->json('data');

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(200);

        $this->assertEquals('12.000', collect($this->balance($itemA))->firstWhere('location_id', $this->location->id)['qty']);
        $this->assertEquals('45.000', collect($this->balance($itemB))->firstWhere('location_id', $this->location->id)['qty']);
    }

    // ── List / validation ───────────────────────────────────────────────

    public function test_list_filters_by_status(): void
    {
        $item = $this->createItem();

        $pending = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->json('data');

        $approved = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->json('data');
        $this->postJson("/api/v1/stock-adjustments/{$approved['id']}/approve")->assertStatus(200);

        $response = $this->getJson('/api/v1/stock-adjustments?status=PENDING_APPROVAL');

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($pending['id'], $ids);
        $this->assertNotContains($approved['id'], $ids);
    }

    public function test_items_array_is_required(): void
    {
        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_rejects_nonexistent_location(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => 999999999,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['location_id']);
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

    public function test_write_permission_required_to_create(): void
    {
        $item = $this->createItem();
        $this->actingAsNoPermissionUser();

        $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->assertStatus(403);
    }

    public function test_modify_permission_required_to_edit(): void
    {
        $item = $this->createItem();

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->json('data');

        $this->actingAsNoPermissionUser();

        $this->putJson("/api/v1/stock-adjustments/{$adjustment['id']}", ['remarks' => 'x'])
            ->assertStatus(403);
    }

    public function test_approve_permission_required(): void
    {
        $item = $this->createItem();

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->json('data');

        $this->actingAsNoPermissionUser();

        $this->postJson("/api/v1/stock-adjustments/{$adjustment['id']}/approve")->assertStatus(403);
    }

    public function test_delete_permission_required(): void
    {
        $item = $this->createItem();

        $adjustment = $this->postJson('/api/v1/stock-adjustments', [
            'adjustment_date' => now()->toDateString(),
            'location_id' => $this->location->id,
            'items' => [['item_id' => $item->id, 'physical_qty' => 1]],
        ])->json('data');

        $this->actingAsNoPermissionUser();

        $this->deleteJson("/api/v1/stock-adjustments/{$adjustment['id']}")->assertStatus(403);
    }
}

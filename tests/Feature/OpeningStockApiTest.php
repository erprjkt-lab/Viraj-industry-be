<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OpeningStockApiTest extends TestCase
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

    public function test_posting_opening_stock_increases_balance_immediately(): void
    {
        $item = $this->createItem();

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 50, 'rate' => 100],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.qty', '50.000')
            ->assertJsonPath('data.items.0.stock_movement_id', fn ($v) => $v !== null);

        $this->assertNotEmpty($response->json('data.entry_number'));

        $balance = $this->getJson("/api/v1/stock/balance?item_id={$item->id}")->json('data');
        $this->assertEquals('50.000', collect($balance)->firstWhere('location_id', $this->location->id)['qty'] ?? null);
    }

    public function test_batch_tracked_item_requires_batch_no(): void
    {
        $item = $this->createItem(['batch_tracking' => true]);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10],
            ],
        ])->assertStatus(422)
            ->assertJsonFragment(["The batch_no field is required for this item's tracking configuration."]);
    }

    public function test_delete_reverses_the_posted_stock(): void
    {
        $item = $this->createItem();

        $openingStock = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 20],
            ],
        ])->json('data');

        $this->deleteJson("/api/v1/opening-stocks/{$openingStock['id']}")
            ->assertStatus(200);

        // getBalanceGroupedByLocation excludes zero-qty rows entirely, so after a full
        // reversal this location shouldn't appear in the balance response at all.
        $balance = $this->getJson("/api/v1/stock/balance?item_id={$item->id}")->json('data');
        $this->assertNull(collect($balance)->firstWhere('location_id', $this->location->id));
    }

    public function test_list_filters_by_item_and_date(): void
    {
        $itemA = $this->createItem();
        $itemB = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $itemA->id, 'location_id' => $this->location->id, 'qty' => 5]],
        ])->assertStatus(201);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $itemB->id, 'location_id' => $this->location->id, 'qty' => 7]],
        ])->assertStatus(201);

        $response = $this->getJson("/api/v1/opening-stocks?item_id={$itemA->id}");

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_multiple_items_in_one_entry_each_post_their_own_movement(): void
    {
        $itemA = $this->createItem();
        $itemB = $this->createItem();

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $itemA->id, 'location_id' => $this->location->id, 'qty' => 5],
                ['item_id' => $itemB->id, 'location_id' => $this->location->id, 'qty' => 9],
            ],
        ]);

        $response->assertStatus(201)->assertJsonCount(2, 'data.items');
    }

    public function test_heat_tracked_item_requires_heat_no(): void
    {
        $item = $this->createItem(['heat_tracking' => true]);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10],
            ],
        ])->assertStatus(422)
            ->assertJsonFragment(["The heat_no field is required for this item's tracking configuration."]);
    }

    public function test_serial_tracked_item_requires_serial_no(): void
    {
        $item = $this->createItem(['serial_tracking' => true]);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonFragment(["The serial_no field is required for this item's tracking configuration."]);
    }

    public function test_untracked_item_defaults_batch_heat_serial_without_error(): void
    {
        $item = $this->createItem();

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 3],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.batch_no', 'GENERAL')
            ->assertJsonPath('data.items.0.heat_no', 'NA')
            ->assertJsonPath('data.items.0.serial_no', 'NA');
    }

    public function test_entry_date_is_required(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 5]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['entry_date']);
    }

    public function test_items_array_is_required_and_cannot_be_empty(): void
    {
        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_rejects_nonexistent_item_id(): void
    {
        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => 999999999, 'location_id' => $this->location->id, 'qty' => 5]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.item_id']);
    }

    public function test_rejects_nonexistent_location_id(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => 999999999, 'qty' => 5]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.location_id']);
    }

    public function test_rejects_zero_and_negative_qty(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 0]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.qty']);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => -5]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.qty']);
    }

    public function test_rejects_negative_rate(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 5, 'rate' => -10]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.rate']);
    }

    public function test_entry_numbers_auto_increment_sequentially(): void
    {
        $item = $this->createItem();

        $first = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ])->json('data');

        $second = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ])->json('data');

        $this->assertNotEquals($first['entry_number'], $second['entry_number']);
    }

    public function test_custom_entry_number_is_respected(): void
    {
        $item = $this->createItem();

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_number' => 'MY-CUSTOM-001',
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ]);

        $response->assertStatus(201)->assertJsonPath('data.entry_number', 'MY-CUSTOM-001');
    }

    public function test_duplicate_entry_number_is_rejected_cleanly(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_number' => 'DUP-001',
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ])->assertStatus(201);

        $this->postJson('/api/v1/opening-stocks', [
            'entry_number' => 'DUP-001',
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['entry_number']);
    }

    public function test_future_entry_date_is_rejected(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->addDays(5)->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['entry_date']);
    }

    public function test_empty_string_entry_number_still_auto_generates(): void
    {
        $item = $this->createItem();

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_number' => '',
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 1]],
        ]);

        $response->assertStatus(201);
        $this->assertNotEmpty($response->json('data.entry_number'));
    }

    public function test_null_rate_and_remarks_are_handled_without_error(): void
    {
        $item = $this->createItem();

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [[
                'item_id' => $item->id,
                'location_id' => $this->location->id,
                'qty' => 5,
                'rate' => null,
                'remarks' => null,
            ]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.items.0.rate', null)
            ->assertJsonPath('data.items.0.remarks', null);
    }

    public function test_show_returns_a_single_entry_with_nested_items(): void
    {
        $item = $this->createItem();

        $created = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 15]],
        ])->json('data');

        $this->getJson("/api/v1/opening-stocks/{$created['id']}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $created['id'])
            ->assertJsonPath('data.items.0.item.id', $item->id)
            ->assertJsonPath('data.items.0.location.id', $this->location->id);
    }

    public function test_show_404s_for_nonexistent_entry(): void
    {
        $this->getJson('/api/v1/opening-stocks/999999999')->assertStatus(404);
    }

    public function test_destroy_404s_for_nonexistent_entry(): void
    {
        $this->deleteJson('/api/v1/opening-stocks/999999999')->assertStatus(404);
    }

    public function test_deleted_entry_no_longer_appears_in_list(): void
    {
        $item = $this->createItem();

        $created = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 2]],
        ])->json('data');

        $this->deleteJson("/api/v1/opening-stocks/{$created['id']}")->assertStatus(200);

        $this->getJson("/api/v1/opening-stocks?item_id={$item->id}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_one_entry_can_post_to_multiple_different_locations(): void
    {
        $item = $this->createItem();
        $locationB = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Second Store',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10],
                ['item_id' => $item->id, 'location_id' => $locationB->id, 'qty' => 25],
            ],
        ]);

        $response->assertStatus(201);

        $balance = $this->getJson("/api/v1/stock/balance?item_id={$item->id}")->json('data');
        $this->assertEquals('10.000', collect($balance)->firstWhere('location_id', $this->location->id)['qty']);
        $this->assertEquals('25.000', collect($balance)->firstWhere('location_id', $locationB->id)['qty']);
    }

    public function test_delete_is_blocked_once_some_of_the_posted_stock_was_already_consumed(): void
    {
        $item = $this->createItem();

        $created = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10]],
        ])->json('data');

        // Consume part of it via a direct stock issue before trying to reverse the
        // opening entry — current balance (6) is now less than what this entry
        // originally posted (10).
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
                'store_location_id' => $this->location->id,
                'batch_no' => 'GENERAL',
                'issued_qty' => 4,
            ]],
        ])->assertStatus(201);

        // Reversing blindly would drive the balance negative (10 - 10 = 0 is fine,
        // but the actual current balance is only 6) — must be blocked, not silently
        // allowed to corrupt the stock balance.
        $this->deleteJson("/api/v1/opening-stocks/{$created['id']}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['opening_stock_id']);

        // Nothing was reversed — balance and the entry itself are both untouched.
        $balance = $this->getJson("/api/v1/stock/balance?item_id={$item->id}")->json('data');
        $this->assertEquals('6.000', collect($balance)->firstWhere('location_id', $this->location->id)['qty']);
        $this->getJson("/api/v1/opening-stocks/{$created['id']}")->assertStatus(200);
    }

    public function test_delete_succeeds_when_nothing_from_this_entry_has_been_consumed(): void
    {
        $item = $this->createItem();

        $created = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10]],
        ])->json('data');

        // Untouched balance equals exactly what was posted — delete must succeed.
        $this->deleteJson("/api/v1/opening-stocks/{$created['id']}")->assertStatus(200);
    }

    public function test_delete_succeeds_when_only_part_was_consumed_but_enough_remains(): void
    {
        $item = $this->createItem();

        $created = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10]],
        ])->json('data');

        // Top up the SAME bucket with a second opening entry so current balance (20)
        // comfortably covers this entry's original 10, even though nothing related
        // to THIS entry was consumed — confirms the guard checks current balance,
        // not some per-entry consumption ledger that doesn't exist.
        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 10]],
        ])->assertStatus(201);

        $this->deleteJson("/api/v1/opening-stocks/{$created['id']}")->assertStatus(200);
    }

    public function test_write_permission_is_required_to_create(): void
    {
        $noPermissionUser = Employee::create([
            'name' => 'No Permission',
            'email' => 'noperm-' . Str::random(10) . '@example.com',
            'username' => 'noperm-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $noPermissionUser->revokePermissionTo($noPermissionUser->getAllPermissions());

        Sanctum::actingAs($noPermissionUser, ['*']);

        $item = $this->createItem();

        $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 5]],
        ])->assertStatus(403);
    }

    public function test_delete_permission_is_required_to_reverse(): void
    {
        $item = $this->createItem();

        $created = $this->postJson('/api/v1/opening-stocks', [
            'entry_date' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'location_id' => $this->location->id, 'qty' => 5]],
        ])->json('data');

        $noPermissionUser = Employee::create([
            'name' => 'No Permission',
            'email' => 'noperm2-' . Str::random(10) . '@example.com',
            'username' => 'noperm2-' . Str::random(10),
            'password' => bcrypt('password'),
        ]);
        $noPermissionUser->revokePermissionTo($noPermissionUser->getAllPermissions());

        Sanctum::actingAs($noPermissionUser, ['*']);

        $this->deleteJson("/api/v1/opening-stocks/{$created['id']}")->assertStatus(403);
    }
}

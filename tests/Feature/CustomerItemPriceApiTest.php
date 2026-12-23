<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerItemPriceApiTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/customer-item-prices';

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(Employee::create([
            'name' => 'Test User',
            'email' => 'test-' . Str::random(10) . '@example.com',
            'username' => 'test-' . Str::random(10),
            'password' => bcrypt('password'),
        ]), ['*']);
    }

    public function test_a_new_price_closes_the_previous_one_for_that_customer_only(): void
    {
        $item = $this->item();
        $shreeRam = $this->customer();
        $other = $this->customer();

        $old = $this->add($shreeRam, $item, 5, $this->day(-15))->assertStatus(201)->json('data.id');
        $current = $this->add($shreeRam, $item, 7, $this->day(0))->assertStatus(201)->json('data.id');
        $upcoming = $this->add($shreeRam, $item, 9, $this->day(10))->assertStatus(201)->json('data.id');
        // Same item, same day, another customer and rate.
        $this->add($other, $item, 8, $this->day(0))->assertStatus(201)->assertJsonPath('data.price_status', 'current');

        $rows = $this->getJson(self::URL . "?item_id={$item->id}&party_id={$shreeRam->id}")->assertStatus(200)->json('data');

        $this->assertSame([$upcoming, $current, $old], array_column($rows, 'id'));
        $this->assertSame(['upcoming', 'current', 'old'], array_column($rows, 'price_status'));
        $this->assertSame([null, $this->day(9), $this->day(-1)], array_column($rows, 'effective_to'));
        $this->assertSame([true, false, false], array_column($rows, 'is_latest'));
    }

    public function test_the_list_filters_by_item_customer_and_date(): void
    {
        $item = $this->item();
        $customer = $this->customer();
        $this->add($customer, $item, 5, $this->day(-15));
        $this->add($customer, $item, 7, $this->day(0));
        $this->add($this->customer(), $item, 8, $this->day(0));

        $this->getJson(self::URL . "?item_id={$item->id}")->assertJsonPath('meta.total', 3);
        $this->getJson(self::URL . "?item_id={$item->id}&party_id={$customer->id}")->assertJsonPath('meta.total', 2);
        $this->getJson(self::URL . "?item_id={$item->id}&from_date={$this->day(-20)}&to_date={$this->day(-1)}")
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.rate', '5.0000');
    }

    public function test_a_price_must_start_after_the_last_one(): void
    {
        $item = $this->item();
        $customer = $this->customer();
        $this->add($customer, $item, 5, $this->day(0))->assertStatus(201);

        $this->add($customer, $item, 7, $this->day(0))->assertStatus(422)->assertJsonValidationErrors('effective_from');
        $this->add($customer, $item, 7, $this->day(-1))->assertStatus(422)->assertJsonValidationErrors('effective_from');
        $this->add($customer, $item, 0, $this->day(1))->assertStatus(422)->assertJsonValidationErrors('rate');
    }

    public function test_only_the_newest_price_can_be_changed_or_deleted(): void
    {
        $item = $this->item();
        $customer = $this->customer();
        $old = $this->add($customer, $item, 5, $this->day(-15))->json('data.id');
        $new = $this->add($customer, $item, 7, $this->day(0))->json('data.id');

        $this->putJson(self::URL . "/{$old}", ['rate' => 6])->assertStatus(422);
        $this->deleteJson(self::URL . "/{$old}")->assertStatus(422);

        $this->putJson(self::URL . "/{$new}", ['rate' => 7.5, 'effective_from' => $this->day(0)])
            ->assertStatus(200)
            ->assertJsonPath('data.rate', '7.5000');
        $this->putJson(self::URL . "/{$new}", ['effective_from' => $this->day(-15)])->assertStatus(422);

        // Deleting the newest brings the one before it back.
        $this->deleteJson(self::URL . "/{$new}")->assertStatus(200);
        $this->getJson(self::URL . "/{$old}")
            ->assertJsonPath('data.price_status', 'current')
            ->assertJsonPath('data.effective_to', null);
    }

    private function day(int $offset): string
    {
        return now('Asia/Kolkata')->addDays($offset)->toDateString();
    }

    private function add(PartyMaster $customer, ItemMaster $item, float $rate, string $from)
    {
        return $this->postJson(self::URL, [
            'party_id' => $customer->id,
            'item_id' => $item->id,
            'rate' => $rate,
            'effective_from' => $from,
        ]);
    }

    private function customer(): PartyMaster
    {
        return PartyMaster::create(['party_code' => 'C-' . Str::random(6), 'party_name' => 'Customer', 'role' => 'customer', 'status' => 1]);
    }

    private function item(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Iron Plate',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }
}

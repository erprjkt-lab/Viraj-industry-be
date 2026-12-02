<?php

namespace Tests\Unit;

use App\Models\ItemStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    protected StockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        $this->app['db']->setDefaultConnection('sqlite');

        Schema::create('item_stocks', function ($table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('location_id');
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->string('serial_no', 100)->default('NA');
            $table->decimal('qty', 18, 3)->default(0);
            $table->decimal('avg_rate', 18, 2)->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['item_id', 'location_id', 'batch_no', 'heat_no', 'serial_no']);
        });

        Schema::create('stock_movement', function ($table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('location_id');
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->string('serial_no', 100)->default('NA');
            $table->tinyInteger('transaction_type');
            $table->unsignedBigInteger('trans_id');
            $table->unsignedBigInteger('trans_item_id');
            $table->dateTime('transaction_date');
            $table->decimal('quantity', 18, 3);
            $table->tinyInteger('in_out');
            $table->decimal('rate', 18, 2)->nullable();
            $table->unsignedBigInteger('reference_movement_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('created_at')->useCurrent();
        });

        $this->service = new StockService();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('stock_movement');
        Schema::dropIfExists('item_stocks');

        parent::tearDown();
    }

    protected function baseParams(array $overrides = []): array
    {
        return array_merge([
            'item_id' => 1,
            'location_id' => 10,
            'batch_no' => 'B001',
            'heat_no' => 'H001',
            'serial_no' => 'NA',
            'qty' => 100,
            'rate' => 50,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ], $overrides);
    }

    public function test_stock_in_creates_balance_and_movement(): void
    {
        $movement = $this->service->stockIn($this->baseParams());

        $this->assertSame(StockMovement::IN, $movement->in_out);
        $this->assertEquals(100, $movement->quantity);

        $balance = $this->service->getBalance(1, 10, 'B001', 'H001', 'NA');
        $this->assertEquals(100, $balance);
    }

    public function test_stock_in_accumulates_into_one_balance_row_across_calls(): void
    {
        $this->service->stockIn($this->baseParams(['qty' => 40, 'trans_id' => 1]));
        $this->service->stockIn($this->baseParams(['qty' => 60, 'trans_id' => 2]));

        $this->assertEquals(1, ItemStock::count());
        $this->assertEquals(100, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
        $this->assertEquals(2, StockMovement::count());
    }

    public function test_stock_out_reduces_balance(): void
    {
        $this->service->stockIn($this->baseParams(['qty' => 100]));
        $this->service->stockOut($this->baseParams(['qty' => 30]));

        $this->assertEquals(70, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
    }

    public function test_stock_out_rejects_negative_balance(): void
    {
        $this->service->stockIn($this->baseParams(['qty' => 10]));

        $this->expectException(ValidationException::class);

        $this->service->stockOut($this->baseParams(['qty' => 50]));
    }

    public function test_stock_out_allows_negative_when_flag_passed(): void
    {
        $this->service->stockIn($this->baseParams(['qty' => 10]));

        $movement = $this->service->stockOut($this->baseParams(['qty' => 50]), true);

        $this->assertSame(StockMovement::OUT, $movement->in_out);
        $this->assertEquals(-40, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
    }

    public function test_move_stock_transfers_between_locations(): void
    {
        $this->service->stockIn($this->baseParams(['location_id' => 10, 'qty' => 100]));

        [$out, $in] = $this->service->moveStock(
            $this->baseParams(['location_id' => 10, 'qty' => 40]),
            $this->baseParams(['location_id' => 20, 'qty' => 40])
        );

        $this->assertSame(StockMovement::OUT, $out->in_out);
        $this->assertSame(StockMovement::IN, $in->in_out);
        $this->assertEquals(60, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
        $this->assertEquals(40, $this->service->getBalance(1, 20, 'B001', 'H001', 'NA'));
    }

    public function test_reverse_restores_balance_and_references_original(): void
    {
        $movement = $this->service->stockIn($this->baseParams(['qty' => 100]));

        $reversal = $this->service->reverse($movement->id);

        $this->assertSame(StockMovement::OUT, $reversal->in_out);
        $this->assertSame($movement->id, $reversal->reference_movement_id);
        $this->assertSame(StockMovement::TYPE_REVERSAL, $reversal->transaction_type);
        $this->assertEquals(0, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
    }

    public function test_reverse_of_an_out_movement_adds_stock_back(): void
    {
        $this->service->stockIn($this->baseParams(['qty' => 100]));
        $outMovement = $this->service->stockOut($this->baseParams(['qty' => 30]));

        $this->service->reverse($outMovement->id);

        $this->assertEquals(100, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
    }

    public function test_get_balance_returns_zero_when_no_row_exists(): void
    {
        $this->assertEquals('0.000', $this->service->getBalance(99, 99, 'GENERAL', 'NA', 'NA'));
    }

    public function test_get_balance_grouped_by_location_returns_all_nonzero_rows(): void
    {
        $this->service->stockIn($this->baseParams(['location_id' => 10, 'qty' => 50]));
        $this->service->stockIn($this->baseParams(['location_id' => 20, 'qty' => 25]));

        $balances = $this->service->getBalanceGroupedByLocation(1);

        $this->assertCount(2, $balances);
    }

    public function test_sequential_calls_produce_correct_final_balance(): void
    {
        // Stand-in for a true multi-process concurrency test: pcntl_fork isn't available on
        // Windows PHP, so this asserts the locked read/write path stays correct under a burst
        // of sequential calls at the same key rather than genuine parallel execution.
        $expected = 0;

        for ($i = 1; $i <= 20; $i++) {
            $qty = $i % 2 === 0 ? $i : -$i;

            if ($qty > 0) {
                $this->service->stockIn($this->baseParams(['qty' => $qty, 'trans_id' => $i]));
                $expected += $qty;
            } else {
                $this->service->stockOut($this->baseParams(['qty' => abs($qty), 'trans_id' => $i]), true);
                $expected -= abs($qty);
            }
        }

        $this->assertEquals($expected, $this->service->getBalance(1, 10, 'B001', 'H001', 'NA'));
    }
}

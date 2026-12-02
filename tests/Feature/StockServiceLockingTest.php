<?php

namespace Tests\Feature;

use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockServiceLockingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_stock_in_issues_a_locking_read_against_item_stocks(): void
    {
        $queries = [];

        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $location = \App\Models\Location::create([
            'code' => 'LOCK-TEST-' . uniqid(),
            'name' => 'Locking Test Location',
        ]);

        app(StockService::class)->stockIn([
            'item_id' => 999001,
            'location_id' => $location->id,
            'batch_no' => 'LOCK-TEST',
            'heat_no' => 'NA',
            'serial_no' => 'NA',
            'qty' => 5,
            'rate' => 10,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);

        $lockingQueries = array_filter($queries, fn ($sql) => str_contains(strtolower($sql), 'for update'));

        $this->assertNotEmpty($lockingQueries, 'Expected StockService::stockIn to issue a SELECT ... FOR UPDATE locking read.');
    }
}

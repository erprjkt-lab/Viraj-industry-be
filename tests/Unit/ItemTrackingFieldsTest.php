<?php

namespace Tests\Unit;

use App\Models\ItemMaster;
use App\Repositories\ItemRepository;
use App\Services\ItemService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ItemTrackingFieldsTest extends TestCase
{
    protected ItemService $service;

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

        Schema::create('item_master', function ($table) {
            $table->id();
            $table->unsignedTinyInteger('item_type')->default(0);
            $table->string('item_code', 20)->unique();
            $table->string('item_name', 150);
            $table->unsignedBigInteger('category_id')->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->unsignedBigInteger('alternate_uom_id')->default(0);
            $table->unsignedBigInteger('party_id')->default(0);
            $table->unsignedBigInteger('material_grade')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->boolean('batch_tracking')->default(false);
            $table->boolean('heat_tracking')->default(false);
            $table->boolean('serial_tracking')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        $this->service = new ItemService(new ItemRepository(new ItemMaster()));
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('item_master');

        parent::tearDown();
    }

    public function test_tracking_fields_default_to_false_when_not_provided(): void
    {
        $item = $this->service->createItem([
            'item_name' => 'Steel Coil',
        ], ItemMaster::TYPE_RM);

        $this->assertFalse($item->batch_tracking);
        $this->assertFalse($item->heat_tracking);
        $this->assertFalse($item->serial_tracking);
    }

    public function test_tracking_fields_can_be_enabled_independently_in_any_combination(): void
    {
        $item = $this->service->createItem([
            'item_name' => 'Heat Treated Bar',
            'batch_tracking' => false,
            'heat_tracking' => true,
            'serial_tracking' => false,
        ], ItemMaster::TYPE_RM);

        $this->assertFalse($item->batch_tracking);
        $this->assertTrue($item->heat_tracking);
        $this->assertFalse($item->serial_tracking);

        $item2 = $this->service->createItem([
            'item_name' => 'Precision Gauge Head',
            'batch_tracking' => true,
            'heat_tracking' => true,
            'serial_tracking' => true,
        ], ItemMaster::TYPE_GAUGE_INSTRUMENT);

        $this->assertTrue($item2->batch_tracking);
        $this->assertTrue($item2->heat_tracking);
        $this->assertTrue($item2->serial_tracking);
    }

    public function test_update_can_toggle_each_tracking_field_independently(): void
    {
        $item = $this->service->createItem([
            'item_name' => 'Machined Part',
        ], ItemMaster::TYPE_FG);

        $updated = $this->service->updateItem(ItemMaster::TYPE_FG, $item->id, [
            'serial_tracking' => true,
        ]);

        $this->assertFalse($updated->batch_tracking);
        $this->assertFalse($updated->heat_tracking);
        $this->assertTrue($updated->serial_tracking);

        $updated = $this->service->updateItem(ItemMaster::TYPE_FG, $item->id, [
            'batch_tracking' => true,
            'serial_tracking' => false,
        ]);

        $this->assertTrue($updated->batch_tracking);
        $this->assertFalse($updated->heat_tracking);
        $this->assertFalse($updated->serial_tracking);
    }

    public function test_existing_item_created_before_tracking_fields_still_loads_with_defaults(): void
    {
        // Simulates a pre-migration row: inserted without touching the new columns at all.
        \Illuminate\Support\Facades\DB::table('item_master')->insert([
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-LEGACY',
            'item_name' => 'Legacy Item',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = $this->service->getItemById(ItemMaster::TYPE_RM, ItemMaster::where('item_code', 'RM-LEGACY')->first()->id);

        $this->assertSame('RM-LEGACY', $item->item_code);
        $this->assertFalse($item->batch_tracking);
        $this->assertFalse($item->heat_tracking);
        $this->assertFalse($item->serial_tracking);
    }
}

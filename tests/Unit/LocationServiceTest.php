<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Repositories\LocationRepository;
use App\Services\LocationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LocationServiceTest extends TestCase
{
    protected LocationService $service;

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

        Schema::create('location_master', function ($table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->unsignedBigInteger('parent_location_id')->nullable();
            $table->tinyInteger('location_type')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->service = new LocationService(new LocationRepository(new Location()));
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('location_master');

        parent::tearDown();
    }

    public function test_self_parenting_is_rejected(): void
    {
        $location = $this->service->createLocation(['code' => 'WH-01', 'name' => 'Warehouse']);

        $this->expectException(ValidationException::class);

        $this->service->updateLocation($location->id, ['parent_location_id' => $location->id]);
    }

    public function test_descendant_as_parent_is_rejected(): void
    {
        $parent = $this->service->createLocation(['code' => 'PARENT', 'name' => 'Parent']);
        $child = $this->service->createLocation([
            'code' => 'CHILD',
            'name' => 'Child',
            'parent_location_id' => $parent->id,
        ]);

        $this->expectException(ValidationException::class);

        $this->service->updateLocation($parent->id, ['parent_location_id' => $child->id]);
    }

    public function test_unrelated_parent_reassignment_is_allowed(): void
    {
        $branchA = $this->service->createLocation(['code' => 'A', 'name' => 'A']);
        $branchB = $this->service->createLocation(['code' => 'B', 'name' => 'B']);

        $updated = $this->service->updateLocation($branchA->id, ['parent_location_id' => $branchB->id]);

        $this->assertSame($branchB->id, $updated->parent_location_id);
    }

    public function test_is_locked_is_true_only_for_system_types(): void
    {
        $userDefined = $this->service->createLocation(['code' => 'U1', 'name' => 'User Defined']);
        $this->assertFalse($this->service->isLocked($userDefined->id));

        $systemLocation = Location::create(['code' => 'QC', 'name' => 'QC Hold', 'location_type' => 1]);
        $this->assertTrue($this->service->isLocked($systemLocation->id));
    }

    public function test_is_in_use_reflects_children(): void
    {
        $parent = $this->service->createLocation(['code' => 'PARENT2', 'name' => 'Parent']);
        $this->assertFalse($this->service->isInUse($parent->id));

        $this->service->createLocation(['code' => 'CHILD2', 'name' => 'Child', 'parent_location_id' => $parent->id]);
        $this->assertTrue($this->service->isInUse($parent->id));
    }

    public function test_deactivate_sets_is_active_false(): void
    {
        $location = $this->service->createLocation(['code' => 'LEAF', 'name' => 'Leaf']);

        $deactivated = $this->service->deactivateLocation($location->id);

        $this->assertFalse($deactivated->is_active);
    }

    public function test_delete_soft_deletes_and_hides_from_default_queries(): void
    {
        $location = $this->service->createLocation(['code' => 'DEL', 'name' => 'To Delete']);

        $this->service->deleteLocation($location->id);

        $this->assertNull(Location::find($location->id));
        $this->assertNotNull(Location::withTrashed()->find($location->id));
        $this->assertNotNull(Location::withTrashed()->find($location->id)->deleted_at);
    }
}

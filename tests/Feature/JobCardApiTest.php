<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\Uom;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardApiTest extends TestCase
{
    use DatabaseTransactions;

    protected Uom $uom;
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

        $this->uom = Uom::create([
            'name' => 'Nos',
            'code' => 'NOS-' . Str::random(6),
            'status' => 1,
        ]);

        $this->location = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Finished Goods Store',
            'is_active' => true,
        ]);
    }

    protected function createItem(array $overrides = []): ItemMaster
    {
        return ItemMaster::create(array_merge([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Finished Good',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $overrides));
    }

    protected function processName(string $label): string
    {
        return $label . ' ' . Str::random(8);
    }

    protected function defineActiveRoute(ItemMaster $item, array $processIds): void
    {
        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => collect($processIds)->map(fn ($id) => ['process_id' => $id])->all(),
        ])->assertStatus(201);
    }

    protected function createProcess(string $label): int
    {
        return $this->postJson('/api/v1/processes', [
            'process_name' => $this->processName($label),
        ])->json('data.id');
    }

    public function test_job_card_snapshots_the_item_active_route(): void
    {
        $item = $this->createItem();
        $machining = $this->createProcess('Machining');
        $cutting = $this->createProcess('Cutting');
        $this->defineActiveRoute($item, [$machining, $cutting]);

        $response = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.routes.0.process_id', $machining)
            ->assertJsonPath('data.routes.0.sequence_no', 1)
            ->assertJsonPath('data.routes.1.process_id', $cutting)
            ->assertJsonPath('data.routes.1.sequence_no', 2);

        $this->assertNotEmpty($response->json('data.job_card_number'));
    }

    public function test_job_card_creation_rejects_item_with_no_active_route_and_no_override(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.item_id.0',
                'This item has no active process route defined, and no route override was supplied.'
            );
    }

    public function test_job_card_accepts_a_route_override_for_rework(): void
    {
        $item = $this->createItem();
        $inspection = $this->createProcess('Inspection');

        $response = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(1)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 5,
            'output_location_id' => $this->location->id,
            'manufacturing_route' => 2, // rework
            'route' => [['process_id' => $inspection]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.manufacturing_route', 2)
            ->assertJsonPath('data.routes.0.process_id', $inspection)
            ->assertJsonCount(1, 'data.routes');
    }

    public function test_job_card_list_can_be_filtered_by_item(): void
    {
        $item = $this->createItem();
        $other = $this->createItem(['item_name' => 'Other Item']);
        $process = $this->createProcess('Packing');
        $this->defineActiveRoute($item, [$process]);
        $this->defineActiveRoute($other, [$process]);

        $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(1)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 1,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201);

        $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(1)->toDateString(),
            'item_id' => $other->id,
            'ordered_qty' => 1,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201);

        $response = $this->getJson("/api/v1/job-cards?item_id={$item->id}");

        $response->assertStatus(200);
        $itemIds = collect($response->json('data'))->pluck('item_id')->unique();
        $this->assertEquals([$item->id], $itemIds->values()->all());
    }

    public function test_job_card_can_be_updated_and_deleted_while_draft(): void
    {
        $item = $this->createItem();
        $process = $this->createProcess('Assembly');
        $this->defineActiveRoute($item, [$process]);

        $jobCard = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(1)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 1,
            'output_location_id' => $this->location->id,
        ])->json('data');

        $this->putJson("/api/v1/job-cards/{$jobCard['id']}", ['ordered_qty' => 25])
            ->assertStatus(200)
            ->assertJsonPath('data.ordered_qty', '25.000');

        $this->deleteJson("/api/v1/job-cards/{$jobCard['id']}")->assertStatus(200);

        $this->assertSoftDeleted('job_cards', ['id' => $jobCard['id']]);
    }

    public function test_job_card_cannot_be_updated_once_out_of_draft(): void
    {
        $item = $this->createItem();
        $process = $this->createProcess('Welding');
        $this->defineActiveRoute($item, [$process]);

        $jobCard = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(1)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 1,
            'output_location_id' => $this->location->id,
        ])->json('data');

        \App\Models\JobCard::whereKey($jobCard['id'])->update(['status' => \App\Models\JobCard::STATUS_IN_PROGRESS]);

        $this->putJson("/api/v1/job-cards/{$jobCard['id']}", ['ordered_qty' => 99])
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A job card can only be edited while in draft status.');

        $this->deleteJson("/api/v1/job-cards/{$jobCard['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A job card can only be deleted while in draft status.');
    }
}

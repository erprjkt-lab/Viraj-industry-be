<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemBom;
use App\Models\ItemMaster;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\Uom;
use App\Services\StockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MaterialReturnApiTest extends TestCase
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

        $this->uom = \App\Models\Uom::create([
            'name' => 'Nos',
            'code' => 'NOS-' . Str::random(6),
            'status' => 1,
        ]);

        $this->location = Location::create([
            'code' => 'WH-' . Str::random(6),
            'name' => 'Store',
            'is_active' => true,
        ]);
    }

    protected function createItem(int $type, array $overrides = []): ItemMaster
    {
        return ItemMaster::create(array_merge([
            'item_type' => $type,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ], $overrides));
    }

    protected function seedStock(ItemMaster $item, float $qty): void
    {
        app(StockService::class)->stockIn([
            'item_id' => $item->id,
            'location_id' => $this->location->id,
            'qty' => $qty,
            'transaction_type' => StockMovement::TYPE_GRN_RECEIPT,
            'trans_id' => 1,
            'trans_item_id' => 1,
        ]);
    }

    protected function createJobCardWithRoute(ItemMaster $item, string $processLabel): array
    {
        $process = $this->postJson('/api/v1/processes', [
            'process_name' => $processLabel . ' ' . Str::random(8),
        ])->json('data.id');

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $process]],
        ])->assertStatus(201);

        return $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 10,
            'output_location_id' => $this->location->id,
        ])->assertStatus(201)->json('data');
    }

    public function test_material_return_reduces_outstanding_balance_and_posts_stock(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $jobCard = $this->createJobCardWithRoute($fg, 'Machining');

        ItemBom::create([
            'item_id' => $fg->id,
            'component_item_id' => $rm->id,
            'quantity_per_unit' => 1,
            'uom_id' => $this->uom->id,
            'status' => 1,
        ]);

        $this->seedStock($rm, 100);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => 10],
            ],
        ])->assertStatus(201);

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-returns", [
            'component_item_id' => $rm->id,
            'store_location_id' => $this->location->id,
            'returned_qty' => 4,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.returned_qty', '4.000');

        $balance = app(StockService::class)->getBalance($rm->id, $this->location->id, 'GENERAL', 'NA', 'NA');
        $this->assertEquals('94.000', $balance); // 100 - 10 issued + 4 returned

        $requirements = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/bom-requirements")->json('data');
        $this->assertEquals('4.000', $requirements[0]['returned_qty']);
    }

    public function test_material_return_rejects_qty_exceeding_outstanding_issued(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $jobCard = $this->createJobCardWithRoute($fg, 'Machining');

        $this->seedStock($rm, 100);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-issues", [
            'component_item_id' => $rm->id,
            'batches' => [
                ['store_location_id' => $this->location->id, 'issued_qty' => 5],
            ],
        ])->assertStatus(201);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-returns", [
            'component_item_id' => $rm->id,
            'store_location_id' => $this->location->id,
            'returned_qty' => 6,
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.returned_qty.0',
                'Returned quantity cannot exceed the outstanding issued quantity for this component.'
            );
    }

    public function test_material_return_rejects_component_never_issued(): void
    {
        $fg = $this->createItem(ItemMaster::TYPE_FG);
        $rm = $this->createItem(ItemMaster::TYPE_RM);
        $jobCard = $this->createJobCardWithRoute($fg, 'Machining');

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/material-returns", [
            'component_item_id' => $rm->id,
            'store_location_id' => $this->location->id,
            'returned_qty' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('errors.component_item_id.0', 'No material has been issued for this component on this job card.');
    }
}

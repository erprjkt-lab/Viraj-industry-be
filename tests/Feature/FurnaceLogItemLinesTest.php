<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\FurnaceLogItemLine;
use App\Models\ItemMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FurnaceLogItemLinesTest extends TestCase
{
    use DatabaseTransactions;

    protected ItemMaster $furnace;

    protected ItemMaster $capBearing;

    protected ItemMaster $towHook;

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

        $this->furnace = $this->item('Furnace ' . Str::random(4));
        $this->capBearing = $this->item('Cap Bearing');
        $this->towHook = $this->item('Tow Hook');
    }

    protected function item(string $name): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => $name,
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function createLogWithTwoItems(): array
    {
        return $this->postJson('/api/v1/furnace-logs', [
            'log_date' => '2026-12-21',
            'furnace_id' => $this->furnace->id,
            'items' => [[
                'sr_no' => 1,
                'melting_c' => 3.4,
                'lines' => [
                    ['item_id' => $this->capBearing->id, 'heat_code' => 'H-120', 'mould_box_nos' => '12, 13'],
                    ['item_id' => $this->towHook->id, 'heat_code' => 'H-121', 'mould_box_nos' => '15, 16'],
                ],
            ]],
        ])->assertStatus(201)->json('data');
    }

    public function test_one_heat_saves_several_item_rows_and_mirrors_the_first(): void
    {
        $log = $this->createLogWithTwoItems();
        $heat = $log['items'][0];

        $this->assertCount(2, $heat['lines']);
        $this->assertSame('Cap Bearing', $heat['lines'][0]['item_name']);
        $this->assertSame('H-121', $heat['lines'][1]['heat_code']);
        $this->assertSame('15, 16', $heat['lines'][1]['mould_box_nos']);

        // The heat's own columns follow its first row.
        $this->assertSame($this->capBearing->id, $heat['item_id']);
        $this->assertSame('H-120', $heat['heat_code']);
        $this->assertSame('12, 13', $heat['mould_box_nos']);
    }

    public function test_several_item_rows_still_count_as_one_heat(): void
    {
        $this->createLogWithTwoItems();

        $this->getJson("/api/v1/furnace-logs/heat-count?furnace_id={$this->furnace->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.lifetime_total', 1);
    }

    public function test_saving_a_heat_replaces_its_item_rows(): void
    {
        $log = $this->createLogWithTwoItems();
        $heatId = $log['items'][0]['id'];

        $heat = $this->putJson("/api/v1/furnace-logs/{$log['id']}", [
            'items' => [[
                'id' => $heatId,
                'sr_no' => 1,
                'lines' => [
                    ['item_id' => $this->towHook->id, 'heat_code' => 'H-200', 'mould_box_nos' => '20'],
                    // Blank rows are dropped.
                    ['item_id' => null, 'heat_code' => '', 'mould_box_nos' => null],
                ],
            ]],
        ])->assertStatus(200)->json('data.items.0');

        $this->assertCount(1, $heat['lines']);
        $this->assertSame('H-200', $heat['lines'][0]['heat_code']);
        $this->assertSame($this->towHook->id, $heat['item_id']);
        $this->assertSame(1, FurnaceLogItemLine::where('furnace_log_item_id', $heatId)->count());
        $this->assertDatabaseMissing('furnace_log_item_lines', ['furnace_log_item_id' => $heatId, 'heat_code' => 'H-120']);
    }

    public function test_an_older_client_sending_one_item_gets_one_row(): void
    {
        $heat = $this->postJson('/api/v1/furnace-logs', [
            'log_date' => '2026-12-21',
            'furnace_id' => $this->furnace->id,
            'items' => [[
                'sr_no' => 1,
                'item_id' => $this->capBearing->id,
                'heat_code' => 'H-7',
                'mould_box_nos' => '4',
            ]],
        ])->assertStatus(201)->json('data.items.0');

        $this->assertCount(1, $heat['lines']);
        $this->assertSame($this->capBearing->id, $heat['lines'][0]['item_id']);
        $this->assertSame('H-7', $heat['lines'][0]['heat_code']);
        $this->assertSame('4', $heat['lines'][0]['mould_box_nos']);
    }

    public function test_search_finds_a_heat_code_on_any_item_row(): void
    {
        $log = $this->createLogWithTwoItems();

        $ids = collect($this->getJson('/api/v1/furnace-logs?search=H-121')->assertStatus(200)->json('data'))
            ->pluck('id');

        $this->assertContains($log['id'], $ids);
    }

    public function test_selected_heats_pdf_renders_a_heat_with_several_items(): void
    {
        $log = $this->createLogWithTwoItems();

        $response = $this->get("/api/v1/furnace-logs/heats/pdf?ids={$log['items'][0]['id']}");

        $response->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}

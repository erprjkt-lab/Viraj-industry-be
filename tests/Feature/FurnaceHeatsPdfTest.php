<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\FurnaceLog;
use App\Models\FurnaceLogItem;
use App\Models\ItemMaster;
use App\Services\FurnaceLogService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FurnaceHeatsPdfTest extends TestCase
{
    use DatabaseTransactions;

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

    protected function heat(FurnaceLog $log, int $srNo, array $values = []): FurnaceLogItem
    {
        return FurnaceLogItem::create(array_merge([
            'furnace_log_id' => $log->id,
            'sr_no' => $srNo,
            'sequence_no' => $srNo,
        ], $values));
    }

    /** Two days, two furnaces: Zeta on day 1, Alpha on day 1, Alpha on day 2. */
    protected function heats(): array
    {
        $alpha = $this->item('Alpha Furnace ' . Str::random(4));
        $zeta = $this->item('Zeta Furnace ' . Str::random(4));
        $casting = $this->item('Tow Hook IC384347');

        $day2Alpha = FurnaceLog::create(['log_date' => '2026-12-12', 'furnace_id' => $alpha->id]);
        $day1Zeta = FurnaceLog::create(['log_date' => '2026-12-11', 'furnace_id' => $zeta->id]);
        $day1Alpha = FurnaceLog::create(['log_date' => '2026-12-11', 'furnace_id' => $alpha->id]);

        return [
            'day2Alpha' => $this->heat($day2Alpha, 1, ['item_id' => $casting->id, 'heat_code' => '02', 'melting_c' => 2, 'loading_time' => '08:45']),
            'day1Zeta' => $this->heat($day1Zeta, 1, ['heat_code' => '120']),
            'day1Alpha2' => $this->heat($day1Alpha, 2),
            'day1Alpha1' => $this->heat($day1Alpha, 1, ['heat_code' => '5']),
        ];
    }

    public function test_selected_heats_print_as_one_pdf(): void
    {
        $heats = $this->heats();
        $ids = collect($heats)->pluck('id')->implode(',');

        $response = $this->get("/api/v1/furnace-logs/heats/pdf?ids={$ids}");

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_heats_are_ordered_by_date_then_furnace_then_sheet_position(): void
    {
        $heats = $this->heats();

        $ordered = app(FurnaceLogService::class)
            ->getHeatsForPrint(collect($heats)->pluck('id')->all())
            ->pluck('id')
            ->all();

        $this->assertSame([
            $heats['day1Alpha1']->id,
            $heats['day1Alpha2']->id,
            $heats['day1Zeta']->id,
            $heats['day2Alpha']->id,
        ], $ordered);
    }

    public function test_heats_of_a_deleted_day_log_are_left_out(): void
    {
        $heats = $this->heats();
        $heats['day1Zeta']->furnaceLog->delete();

        $ids = app(FurnaceLogService::class)
            ->getHeatsForPrint(collect($heats)->pluck('id')->all())
            ->pluck('id');

        $this->assertNotContains($heats['day1Zeta']->id, $ids);
        $this->assertCount(3, $ids);
    }

    public function test_an_empty_selection_is_rejected(): void
    {
        $this->getJson('/api/v1/furnace-logs/heats/pdf')
            ->assertStatus(422)
            ->assertJsonPath('errors.ids.0', 'Select at least one heat to print.');
    }

    public function test_a_non_numeric_id_is_rejected(): void
    {
        $this->getJson('/api/v1/furnace-logs/heats/pdf?ids=1,abc')
            ->assertStatus(422);
    }

    public function test_unknown_heats_are_rejected(): void
    {
        $this->getJson('/api/v1/furnace-logs/heats/pdf?ids=999999999')
            ->assertStatus(422)
            ->assertJsonPath('errors.ids.0', 'None of the selected heats were found.');
    }
}

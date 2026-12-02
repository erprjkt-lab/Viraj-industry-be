<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\Location;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardQtyRevisionApiTest extends TestCase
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

    protected function createJobCard(): array
    {
        $item = ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);

        $process = $this->postJson('/api/v1/processes', [
            'process_name' => 'Packing ' . Str::random(8),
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

    public function test_qty_revision_updates_job_card_and_records_audit_trail(): void
    {
        $jobCard = $this->createJobCard();

        $response = $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 15,
            'reason' => 'Customer increased order size',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.old_qty', '10.000')
            ->assertJsonPath('data.new_qty', '15.000')
            ->assertJsonPath('data.reason', 'Customer increased order size');

        $this->assertDatabaseHas('job_cards', ['id' => $jobCard['id'], 'ordered_qty' => 15]);

        $list = $this->getJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions")->json('data');
        $this->assertCount(1, $list);
    }

    public function test_qty_revision_is_rejected_once_job_card_is_closed(): void
    {
        $jobCard = $this->createJobCard();

        JobCard::whereKey($jobCard['id'])->update(['status' => JobCard::STATUS_CLOSED]);

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 20,
            'reason' => 'Should be blocked',
        ])->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A completed/closed job card\'s ordered quantity can no longer be revised.');
    }

    public function test_qty_revision_requires_a_reason(): void
    {
        $jobCard = $this->createJobCard();

        $this->postJson("/api/v1/job-cards/{$jobCard['id']}/qty-revisions", [
            'new_qty' => 20,
        ])->assertStatus(422)
            ->assertJsonPath('errors.reason.0', 'The reason field is required.');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\JobCard;
use App\Models\JobCardBomRequirement;
use App\Models\Location;
use App\Models\Process;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobCardDeleteTest extends TestCase
{
    use DatabaseTransactions;

    protected int $processId;

    protected int $jobCardId;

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

        $this->processId = Process::create(['process_name' => 'Moulding ' . Str::random(8)])->id;
        $location = Location::create(['code' => 'WH-' . Str::random(6), 'name' => 'Store', 'is_active' => true]);
        $item = $this->item(ItemMaster::TYPE_FG);

        $this->postJson("/api/v1/items/{$item->id}/process-route", [
            'steps' => [['process_id' => $this->processId]],
        ])->assertStatus(201);

        $this->jobCardId = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $item->id,
            'ordered_qty' => 100,
            'output_location_id' => $location->id,
        ])->assertStatus(201)->json('data.id');
    }

    protected function item(int $type): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => $type,
            'item_code' => 'IT-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function issueMaterial(float $issued, float $returned): void
    {
        JobCardBomRequirement::create([
            'job_card_id' => $this->jobCardId,
            'process_id' => $this->processId,
            'component_item_id' => $this->item(ItemMaster::TYPE_FG)->id,
            'required_qty' => $issued,
            'issued_qty' => $issued,
            'returned_qty' => $returned,
        ]);
    }

    protected function assertBlocked(string $message): void
    {
        $this->deleteJson("/api/v1/job-cards/{$this->jobCardId}")
            ->assertStatus(422)
            ->assertJsonPath('errors.job_card_id.0', $message);

        $this->assertNotSoftDeleted('job_cards', ['id' => $this->jobCardId]);
    }

    public function test_an_untouched_draft_job_card_can_be_deleted(): void
    {
        $this->deleteJson("/api/v1/job-cards/{$this->jobCardId}")->assertStatus(200);

        $this->assertSoftDeleted('job_cards', ['id' => $this->jobCardId]);
    }

    public function test_issued_material_blocks_the_delete(): void
    {
        $this->issueMaterial(50, 20);

        $this->assertBlocked('Material is issued to this job card. Return it or delete the material issue first.');
    }

    public function test_fully_returned_material_does_not_block_the_delete(): void
    {
        $this->issueMaterial(50, 50);

        $this->deleteJson("/api/v1/job-cards/{$this->jobCardId}")->assertStatus(200);
    }

    public function test_an_outsource_request_blocks_the_delete_until_it_is_removed(): void
    {
        $requestId = $this->postJson("/api/v1/job-cards/{$this->jobCardId}/challan-requests", [
            'process_id' => $this->processId,
            'requested_qty' => 100,
        ])->assertStatus(201)->json('data.id');

        $this->assertBlocked('This job card has an outsource request. Delete the request first.');

        $this->deleteJson("/api/v1/challan-requests/{$requestId}")->assertStatus(200);
        $this->deleteJson("/api/v1/job-cards/{$this->jobCardId}")->assertStatus(200);
    }

    public function test_a_started_job_card_cannot_be_deleted(): void
    {
        JobCard::whereKey($this->jobCardId)->update(['status' => JobCard::STATUS_IN_PROGRESS]);

        $this->deleteJson("/api/v1/job-cards/{$this->jobCardId}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A job card can only be deleted while in draft status.');
    }
}

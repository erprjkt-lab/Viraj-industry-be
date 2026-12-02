<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionPlanApiTest extends TestCase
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

    protected function createItem(): ItemMaster
    {
        return ItemMaster::create([
            'item_type' => ItemMaster::TYPE_FG,
            'item_code' => 'FG-' . Str::random(8),
            'item_name' => 'Test Item',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    public function test_plan_can_be_created_updated_and_deleted_while_draft(): void
    {
        $item = $this->createItem();

        $plan = $this->postJson('/api/v1/production-plans', [
            'plan_date' => now()->toDateString(),
            'item_id' => $item->id,
            'planned_qty' => 50,
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.planned_qty', '50.000')
            ->json('data');

        $this->assertNotEmpty($plan['plan_number']);

        $this->putJson("/api/v1/production-plans/{$plan['id']}", ['planned_qty' => 75])
            ->assertStatus(200)
            ->assertJsonPath('data.planned_qty', '75.000');

        $this->deleteJson("/api/v1/production-plans/{$plan['id']}")->assertStatus(200);

        $this->assertSoftDeleted('production_plans', ['id' => $plan['id']]);
    }

    public function test_plan_status_moves_forward_only(): void
    {
        $item = $this->createItem();

        $plan = $this->postJson('/api/v1/production-plans', [
            'plan_date' => now()->toDateString(),
            'item_id' => $item->id,
            'planned_qty' => 50,
        ])->json('data');

        $this->patchJson("/api/v1/production-plans/{$plan['id']}/status", ['status' => 1])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 1);

        $this->patchJson("/api/v1/production-plans/{$plan['id']}/status", ['status' => 1])
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.status.0',
                "A production plan's status can only move forward (draft -> planned -> in_progress -> completed)."
            );

        $this->patchJson("/api/v1/production-plans/{$plan['id']}/status", ['status' => 3])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 3);
    }

    public function test_plan_cannot_be_edited_or_deleted_once_out_of_draft(): void
    {
        $item = $this->createItem();

        $plan = $this->postJson('/api/v1/production-plans', [
            'plan_date' => now()->toDateString(),
            'item_id' => $item->id,
            'planned_qty' => 50,
        ])->json('data');

        $this->patchJson("/api/v1/production-plans/{$plan['id']}/status", ['status' => 1])->assertStatus(200);

        $this->putJson("/api/v1/production-plans/{$plan['id']}", ['planned_qty' => 99])
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A production plan can only be edited while in draft status.');

        $this->deleteJson("/api/v1/production-plans/{$plan['id']}")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A production plan can only be deleted while in draft status.');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ItemMaster;
use App\Models\PurchaseRequisition;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PurchaseRequisitionApiTest extends TestCase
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
            'item_type' => ItemMaster::TYPE_RM,
            'item_code' => 'RM-' . Str::random(8),
            'item_name' => 'Test Raw Material',
            'batch_tracking' => false,
            'heat_tracking' => false,
            'serial_tracking' => false,
        ]);
    }

    protected function createRequisition(ItemMaster $item): array
    {
        return $this->postJson('/api/v1/purchase-requisitions', [
            'requisition_date' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'required_qty' => 50, 'uom_id' => 1],
            ],
        ])->assertStatus(201)->json('data');
    }

    public function test_requisition_is_created_directly_pending_approval_with_no_draft_or_submit_step(): void
    {
        $item = $this->createItem();

        $requisition = $this->createRequisition($item);

        $this->assertEquals('PENDING_APPROVAL', $requisition['status']);
        $this->assertNotEmpty($requisition['requisition_number']);

        // The old submit step no longer exists at all.
        $this->postJson("/api/v1/purchase-requisitions/{$requisition['id']}/submit")
            ->assertStatus(404);
    }

    public function test_pending_approval_requisition_can_be_edited_and_deleted(): void
    {
        $item = $this->createItem();
        $requisition = $this->createRequisition($item);

        $this->putJson("/api/v1/purchase-requisitions/{$requisition['id']}", [
            'remarks' => 'Updated while pending approval',
        ])->assertStatus(200)
            ->assertJsonPath('data.remarks', 'Updated while pending approval');

        $this->deleteJson("/api/v1/purchase-requisitions/{$requisition['id']}")->assertStatus(200);
    }

    public function test_approve_then_edit_or_delete_is_blocked(): void
    {
        $item = $this->createItem();
        $requisition = $this->createRequisition($item);

        $this->postJson("/api/v1/purchase-requisitions/{$requisition['id']}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'APPROVED');

        $this->putJson("/api/v1/purchase-requisitions/{$requisition['id']}", [
            'remarks' => 'Should not be allowed',
        ])->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'A purchase requisition can only be edited or deleted while pending approval.');

        $this->deleteJson("/api/v1/purchase-requisitions/{$requisition['id']}")
            ->assertStatus(422);
    }

    public function test_approve_rejects_an_already_approved_requisition(): void
    {
        $item = $this->createItem();
        $requisition = $this->createRequisition($item);

        $this->postJson("/api/v1/purchase-requisitions/{$requisition['id']}/approve")->assertStatus(200);

        $this->postJson("/api/v1/purchase-requisitions/{$requisition['id']}/approve")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a pending-approval purchase requisition can be approved.');
    }

    public function test_reject_requires_pending_approval_status(): void
    {
        $item = $this->createItem();
        $requisition = $this->createRequisition($item);

        $this->postJson("/api/v1/purchase-requisitions/{$requisition['id']}/reject", [
            'remarks' => 'Not needed right now',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'REJECTED');

        $this->postJson("/api/v1/purchase-requisitions/{$requisition['id']}/reject")
            ->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Only a pending-approval purchase requisition can be rejected.');
    }
}

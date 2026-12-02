<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\RejectionReason;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RejectionReasonApiTest extends TestCase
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

    public function test_reason_crud_lifecycle(): void
    {
        $reason = $this->postJson('/api/v1/rejection-reasons', [
            'type' => 1,
            'reason' => 'Dimension Out of Tolerance',
            'code' => 'DIM-OOT',
        ])->assertStatus(201)
            ->assertJsonPath('data.type', 1)
            ->assertJsonPath('data.reason', 'Dimension Out of Tolerance')
            ->json('data');

        $this->getJson("/api/v1/rejection-reasons/{$reason['id']}")
            ->assertStatus(200)
            ->assertJsonPath('data.code', 'DIM-OOT');

        $this->putJson("/api/v1/rejection-reasons/{$reason['id']}", [
            'reason' => 'Dimension Out of Tolerance (Updated)',
        ])->assertStatus(200)
            ->assertJsonPath('data.reason', 'Dimension Out of Tolerance (Updated)');

        $this->deleteJson("/api/v1/rejection-reasons/{$reason['id']}")->assertStatus(200);
        $this->assertSoftDeleted('rejection_reasons', ['id' => $reason['id']]);
    }

    public function test_index_filters_by_type(): void
    {
        RejectionReason::create(['type' => RejectionReason::TYPE_REJECT, 'reason' => 'Surface Defect']);
        RejectionReason::create(['type' => RejectionReason::TYPE_REWORK, 'reason' => 'Re-machining Required']);

        $rejectReasons = $this->getJson('/api/v1/rejection-reasons?type=1')->json('data');
        $this->assertTrue(collect($rejectReasons)->every(fn ($r) => $r['type'] === 1));

        $reworkReasons = $this->getJson('/api/v1/rejection-reasons?type=2')->json('data');
        $this->assertTrue(collect($reworkReasons)->every(fn ($r) => $r['type'] === 2));
    }
}

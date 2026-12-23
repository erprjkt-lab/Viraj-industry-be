<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Location;
use App\Models\Process;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinishedGoodCavityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(Employee::create([
            'name' => 'Test User',
            'email' => 'test-' . Str::random(10) . '@example.com',
            'username' => 'test-' . Str::random(10),
            'password' => bcrypt('password'),
        ]), ['*']);
    }

    public function test_cavity_is_saved_and_shown_on_the_job_card(): void
    {
        $itemId = $this->postJson('/api/v1/finished-goods', ['item_name' => 'Iron Plate', 'cavity' => 2])
            ->assertStatus(201)
            ->assertJsonPath('data.cavity', 2)
            ->json('data.id');

        $this->postJson("/api/v1/items/{$itemId}/process-route", [
            'steps' => [['process_id' => Process::create(['process_name' => 'Moulding ' . Str::random(8)])->id]],
        ])->assertStatus(201);

        $jobCardId = $this->postJson('/api/v1/job-cards', [
            'job_card_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
            'item_id' => $itemId,
            'ordered_qty' => 10,
            'output_location_id' => Location::create(['code' => 'WH-' . Str::random(6), 'name' => 'Store', 'is_active' => true])->id,
        ])->assertStatus(201)->json('data.id');

        $this->getJson("/api/v1/job-cards/{$jobCardId}")->assertJsonPath('data.item_cavity', 2);

        // It can be cleared again.
        $this->putJson("/api/v1/finished-goods/{$itemId}", ['cavity' => null])->assertStatus(200);
        $this->getJson("/api/v1/job-cards/{$jobCardId}")->assertJsonPath('data.item_cavity', null);
    }

    public function test_cavity_is_optional_but_must_be_a_whole_number(): void
    {
        $this->postJson('/api/v1/finished-goods', ['item_name' => 'Plain'])
            ->assertStatus(201)
            ->assertJsonPath('data.cavity', null);

        foreach (['two', 1.5, 0] as $cavity) {
            $this->postJson('/api/v1/finished-goods', ['item_name' => 'Bad', 'cavity' => $cavity])
                ->assertStatus(422)
                ->assertJsonValidationErrors('cavity');
        }
    }
}

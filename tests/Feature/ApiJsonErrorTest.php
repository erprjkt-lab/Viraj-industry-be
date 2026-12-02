<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiJsonErrorTest extends TestCase
{
    public function test_api_routes_return_json_for_unauthenticated_requests(): void
    {
        $response = $this->get('/api/v1/me');

        $response->assertStatus(401)
            ->assertHeader('content-type', 'application/json');
    }
}

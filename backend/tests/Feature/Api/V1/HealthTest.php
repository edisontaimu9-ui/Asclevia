<?php

namespace Tests\Feature\Api\V1;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_standard_envelope(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.app', 'Asclevia')
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonStructure(['success', 'message', 'data' => ['checks' => ['database', 'cache']], 'meta']);
    }
}

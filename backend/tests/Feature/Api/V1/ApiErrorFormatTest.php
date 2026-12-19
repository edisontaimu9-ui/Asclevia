<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiErrorFormatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->post('/api/v1/_t/validate', function (Request $request) {
            $request->validate(['name' => 'required']);

            return 'unreachable';
        });
        Route::middleware(['api', 'auth:sanctum'])->get('/api/v1/_t/secure', fn () => ['ok' => true]);
        Route::middleware('api')->get('/api/v1/_t/boom', function () {
            throw new \RuntimeException('secret internal detail');
        });
    }

    public function test_unknown_route_returns_not_found_envelope(): void
    {
        $this->getJson('/api/v1/nope')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'not_found');
    }

    public function test_wrong_method_returns_405_envelope(): void
    {
        $this->postJson('/api/v1/health')
            ->assertStatus(405)
            ->assertJsonPath('code', 'method_not_allowed');
    }

    public function test_validation_errors_use_422_envelope(): void
    {
        $this->postJson('/api/v1/_t/validate', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_unauthenticated_returns_401_envelope(): void
    {
        $this->getJson('/api/v1/_t/secure')
            ->assertStatus(401)
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_server_errors_do_not_leak_details_when_not_debugging(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/v1/_t/boom')
            ->assertStatus(500)
            ->assertJsonPath('code', 'server_error');

        $this->assertStringNotContainsString('secret internal detail', $response->getContent());
    }
}

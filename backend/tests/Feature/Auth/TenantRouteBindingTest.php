<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Tenants\Http\Middleware\SetTenantFromUser;
use App\Modules\Tenants\Models\Organisation;
use App\Modules\Tenants\Support\TenantContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TenantNote;
use Tests\TestCase;

/**
 * Proves the tenant is set BEFORE implicit route-model binding runs,
 * so one practice can never load another practice's record by id in a URL.
 */
class TenantRouteBindingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('tenant_test_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('organisation_id')->constrained('organisations');
            $table->string('body');
            $table->timestamps();
        });

        Route::middleware(['api', 'auth:sanctum', SetTenantFromUser::class])
            ->get('/api/v1/_t/bound-notes/{note}', fn (TenantNote $note) => $note);
    }

    public function test_route_model_binding_is_tenant_scoped(): void
    {
        $orgA = Organisation::factory()->create();
        $orgB = Organisation::factory()->create();
        $note = app(TenantContext::class)->run($orgA, fn () => TenantNote::create(['body' => 'A only']));

        $userA = User::factory()->create(['organisation_id' => $orgA->id]);
        $userB = User::factory()->create(['organisation_id' => $orgB->id]);

        $this->withToken($userB->createToken('t')->plainTextToken)
            ->getJson('/api/v1/_t/bound-notes/'.$note->id)
            ->assertStatus(404);

        $this->app['auth']->forgetGuards();
        app(TenantContext::class)->clear();

        $this->withToken($userA->createToken('t')->plainTextToken)
            ->getJson('/api/v1/_t/bound-notes/'.$note->id)
            ->assertOk()
            ->assertJsonPath('body', 'A only');
    }
}

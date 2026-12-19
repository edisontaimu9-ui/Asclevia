<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenants\Exceptions\CrossTenantWriteException;
use App\Modules\Tenants\Exceptions\TenantNotResolvedException;
use App\Modules\Tenants\Http\Middleware\SetTenantFromUser;
use App\Modules\Tenants\Models\Organisation;
use App\Modules\Tenants\Support\TenantContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TenantNote;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private TenantContext $tenant;

    private Organisation $orgA;

    private Organisation $orgB;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('tenant_test_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('organisation_id')->constrained('organisations');
            $table->string('body');
            $table->timestamps();
        });

        $this->tenant = app(TenantContext::class);
        $this->orgA = Organisation::factory()->create();
        $this->orgB = Organisation::factory()->create();

        Route::middleware(['api', SetTenantFromUser::class])->get('/api/v1/_t/notes/{id}', function (string $id) {
            return TenantNote::findOrFail($id);
        });
        Route::middleware(['api', SetTenantFromUser::class])->get('/api/v1/_t/whoami', function () {
            return ['tenant' => app(TenantContext::class)->id()];
        });
    }

    public function test_organisation_uses_ulid_and_defaults(): void
    {
        $this->assertSame(26, strlen($this->orgA->id));
        $this->assertSame('MW', $this->orgA->country);
        $this->assertTrue($this->orgA->isActive());
    }

    public function test_new_records_are_assigned_to_the_current_tenant(): void
    {
        $this->tenant->set($this->orgA);
        $note = TenantNote::create(['body' => 'hello']);

        $this->assertSame($this->orgA->id, $note->organisation_id);
    }

    public function test_queries_only_return_the_current_tenants_records(): void
    {
        $this->tenant->run($this->orgA, fn () => TenantNote::create(['body' => 'A1']));
        $this->tenant->run($this->orgB, fn () => TenantNote::create(['body' => 'B1']));

        $this->tenant->set($this->orgA);
        $this->assertSame(['A1'], TenantNote::pluck('body')->all());

        $this->tenant->set($this->orgB);
        $this->assertSame(['B1'], TenantNote::pluck('body')->all());
    }

    public function test_other_tenants_record_cannot_be_found_by_id(): void
    {
        $note = $this->tenant->run($this->orgA, fn () => TenantNote::create(['body' => 'secret']));

        $this->tenant->set($this->orgB);
        $this->assertNull(TenantNote::find($note->id));
    }

    public function test_without_a_tenant_nothing_is_visible(): void
    {
        $this->tenant->run($this->orgA, fn () => TenantNote::create(['body' => 'A1']));
        $this->tenant->clear();

        $this->assertCount(0, TenantNote::all());
    }

    public function test_creating_without_a_tenant_throws(): void
    {
        $this->expectException(TenantNotResolvedException::class);
        TenantNote::create(['body' => 'orphan']);
    }

    public function test_cannot_create_a_record_for_another_tenant(): void
    {
        $this->tenant->set($this->orgA);

        $note = new TenantNote(['body' => 'sneaky']);
        $note->organisation_id = $this->orgB->id;

        $this->expectException(CrossTenantWriteException::class);
        $note->save();
    }

    public function test_cannot_move_a_record_to_another_tenant(): void
    {
        $this->tenant->set($this->orgA);
        $note = TenantNote::create(['body' => 'mine']);

        $note->organisation_id = $this->orgB->id;

        $this->expectException(CrossTenantWriteException::class);
        $note->save();
    }

    public function test_bypass_is_explicit_and_sees_everything(): void
    {
        $this->tenant->run($this->orgA, fn () => TenantNote::create(['body' => 'A1']));
        $this->tenant->run($this->orgB, fn () => TenantNote::create(['body' => 'B1']));
        $this->tenant->clear();

        $count = $this->tenant->withoutTenancy(fn () => TenantNote::count());

        $this->assertSame(2, $count);
        $this->assertCount(0, TenantNote::all()); // bypass ended
    }

    public function test_context_is_restored_after_run(): void
    {
        $this->tenant->set($this->orgA);
        $this->tenant->run($this->orgB, fn () => null);

        $this->assertSame($this->orgA->id, $this->tenant->id());
    }

    public function test_http_user_cannot_read_another_tenants_record(): void
    {
        $note = $this->tenant->run($this->orgA, fn () => TenantNote::create(['body' => 'A private']));
        $this->tenant->clear();

        $userB = User::factory()->create(['organisation_id' => $this->orgB->id]);

        $this->actingAs($userB)
            ->getJson('/api/v1/_t/notes/'.$note->id)
            ->assertStatus(404)
            ->assertJsonPath('code', 'not_found');
    }

    public function test_http_user_can_read_their_own_tenants_record(): void
    {
        $note = $this->tenant->run($this->orgA, fn () => TenantNote::create(['body' => 'A private']));
        $this->tenant->clear();

        $userA = User::factory()->create(['organisation_id' => $this->orgA->id]);

        $this->actingAs($userA)
            ->getJson('/api/v1/_t/notes/'.$note->id)
            ->assertOk()
            ->assertJsonPath('body', 'A private');
    }

    public function test_middleware_sets_tenant_from_user(): void
    {
        $user = User::factory()->create(['organisation_id' => $this->orgA->id]);

        $this->actingAs($user)
            ->getJson('/api/v1/_t/whoami')
            ->assertOk()
            ->assertJsonPath('tenant', $this->orgA->id);
    }

    public function test_suspended_organisation_is_blocked(): void
    {
        $suspended = Organisation::factory()->suspended()->create();
        $user = User::factory()->create(['organisation_id' => $suspended->id]);

        $this->actingAs($user)
            ->getJson('/api/v1/_t/whoami')
            ->assertStatus(403)
            ->assertJsonPath('code', 'organisation_inactive');
    }

    public function test_platform_user_without_organisation_gets_no_tenant(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/_t/whoami')
            ->assertOk()
            ->assertJsonPath('tenant', null);
    }
}

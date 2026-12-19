<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Tenants\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ngPassw0rd';

    private function payload(array $override = []): array
    {
        return array_merge([
            'organisation_name' => 'Sunrise Nutrition Clinic',
            'name' => 'Dr Jane Banda',
            'email' => 'jane@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $override);
    }

    private function userInOrg(Organisation $org, string $email = 'staff@example.com'): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
            'organisation_id' => $org->id,
        ]);
    }

    public function test_register_creates_organisation_and_owner_with_token(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.organisation.name', 'Sunrise Nutrition Clinic')
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email'], 'organisation' => ['id', 'slug']]])
            ->assertJsonMissingPath('data.user.password');

        $user = User::where('email', 'jane@example.com')->firstOrFail();
        $this->assertNotNull($user->organisation_id);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertNotSame(self::PASSWORD, $user->password);
    }

    public function test_register_normalises_email_case(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'Jane@Example.COM']))->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com']);
    }

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['errors' => ['organisation_name', 'name', 'email', 'password']]);
    }

    public function test_register_rejects_weak_passwords(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['password']]);

        $this->postJson('/api/v1/auth/register', $this->payload(['password' => 'alllowercase1234', 'password_confirmation' => 'alllowercase1234']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_register_requires_password_confirmation(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['password_confirmation' => 'Different1234']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated();

        $this->postJson('/api/v1/auth/register', $this->payload(['organisation_name' => 'Other']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_organisations_with_the_same_name_get_unique_slugs(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated();
        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'second@example.com']))->assertCreated();

        $this->assertSame(2, Organisation::pluck('slug')->unique()->count());
    }

    public function test_register_token_can_call_me_and_sees_own_organisation(): void
    {
        $token = $this->postJson('/api/v1/auth/register', $this->payload())->json('data.token');
        $orgId = Organisation::firstOrFail()->id;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'jane@example.com')
            ->assertJsonPath('data.organisation.id', $orgId);
    }

    public function test_login_succeeds_with_correct_credentials(): void
    {
        $org = Organisation::factory()->create();
        $this->userInOrg($org);

        $this->postJson('/api/v1/auth/login', ['email' => 'STAFF@example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.organisation.id', $org->id)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_fails_the_same_way_for_wrong_password_and_unknown_email(): void
    {
        $this->userInOrg(Organisation::factory()->create());

        $wrong = $this->postJson('/api/v1/auth/login', ['email' => 'staff@example.com', 'password' => 'WrongPassw0rd'])
            ->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'WrongPassw0rd'])
            ->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');

        $this->assertSame($wrong->json('message'), $unknown->json('message'));
    }

    public function test_login_blocked_for_suspended_organisation(): void
    {
        $this->userInOrg(Organisation::factory()->suspended()->create());

        $this->postJson('/api/v1/auth/login', ['email' => 'staff@example.com', 'password' => self::PASSWORD])
            ->assertStatus(403)->assertJsonPath('code', 'organisation_inactive');
    }

    public function test_platform_user_without_organisation_can_login(): void
    {
        User::factory()->create(['email' => 'root@example.com', 'password' => Hash::make(self::PASSWORD)]);

        $this->postJson('/api/v1/auth/login', ['email' => 'root@example.com', 'password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.organisation', null);
    }

    public function test_login_is_rate_limited(): void
    {
        $this->userInOrg(Organisation::factory()->create());

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'staff@example.com', 'password' => 'WrongPassw0rd'])
                ->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'staff@example.com', 'password' => 'WrongPassw0rd'])
            ->assertStatus(429)->assertJsonPath('code', 'too_many_requests');
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401)->assertJsonPath('code', 'unauthenticated');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $this->userInOrg(Organisation::factory()->create());
        $creds = ['email' => 'staff@example.com', 'password' => self::PASSWORD];
        $first = $this->postJson('/api/v1/auth/login', $creds)->json('data.token');
        $second = $this->postJson('/api/v1/auth/login', $creds)->json('data.token');

        $this->withToken($first)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();
        $this->withToken($first)->getJson('/api/v1/auth/me')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_logout_all_revokes_every_token(): void
    {
        $this->userInOrg(Organisation::factory()->create());
        $creds = ['email' => 'staff@example.com', 'password' => self::PASSWORD];
        $first = $this->postJson('/api/v1/auth/login', $creds)->json('data.token');
        $this->postJson('/api/v1/auth/login', $creds);

        $this->withToken($first)->postJson('/api/v1/auth/logout-all')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_tokens_expire(): void
    {
        $this->userInOrg(Organisation::factory()->create());
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'staff@example.com', 'password' => self::PASSWORD])
            ->json('data.token');

        $this->travel(13)->hours();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }
}

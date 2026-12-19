<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Tenants\Models\Organisation;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'Str0ngPassw0rd';

    private const NEW = 'Br4ndNewPassw0rd';

    private function user(): User
    {
        return User::factory()->create([
            'email' => 'staff@example.com',
            'password' => Hash::make(self::OLD),
            'organisation_id' => Organisation::factory()->create()->id,
        ]);
    }

    private function requestToken(User $user): string
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    public function test_forgot_password_sends_a_reset_notification(): void
    {
        $user = $this->user();
        $this->requestToken($user);
        $this->assertTrue(true);
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()
            ->assertJsonPath('success', true);

        Notification::assertNothingSent();
    }

    public function test_reset_link_points_to_the_frontend(): void
    {
        $user = $this->user();
        $token = $this->requestToken($user);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $token) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, config('asclevia.frontend_url').'/reset-password?token='.$token);
        });
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = $this->user();
        $token = $this->requestToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::NEW])->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::OLD])->assertStatus(401);
    }

    public function test_reset_revokes_existing_tokens(): void
    {
        $user = $this->user();
        $user->createToken('phone');
        $user->createToken('laptop');
        $token = $this->requestToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => self::NEW, 'password_confirmation' => self::NEW,
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_token_cannot_be_reused(): void
    {
        $user = $this->user();
        $token = $this->requestToken($user);
        $body = ['token' => $token, 'email' => $user->email, 'password' => self::NEW, 'password_confirmation' => self::NEW];

        $this->postJson('/api/v1/auth/reset-password', $body)->assertOk();
        $this->postJson('/api/v1/auth/reset-password', $body)
            ->assertStatus(422)->assertJsonPath('code', 'invalid_reset_token');
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = $this->user();

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'not-a-real-token', 'email' => $user->email,
            'password' => self::NEW, 'password_confirmation' => self::NEW,
        ])->assertStatus(422)->assertJsonPath('code', 'invalid_reset_token');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_token_for_one_email_cannot_reset_another_account(): void
    {
        $user = $this->user();
        $other = User::factory()->create(['email' => 'other@example.com', 'password' => Hash::make(self::OLD)]);
        $token = $this->requestToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $other->email,
            'password' => self::NEW, 'password_confirmation' => self::NEW,
        ])->assertStatus(422)->assertJsonPath('code', 'invalid_reset_token');

        $this->assertTrue(Hash::check(self::OLD, $other->fresh()->password));
    }

    public function test_new_password_must_meet_the_policy(): void
    {
        $user = $this->user();
        $token = $this->requestToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'weak', 'password_confirmation' => 'weak',
        ])->assertStatus(422)->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['errors' => ['password']]);
    }
}

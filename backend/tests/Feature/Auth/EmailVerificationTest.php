<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Tenants\Models\Organisation;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function unverifiedUser(): User
    {
        return User::factory()->unverified()->create([
            'organisation_id' => Organisation::factory()->create()->id,
        ]);
    }

    public function test_registration_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'organisation_name' => 'Verify Clinic',
            'name' => 'Dr Verify',
            'email' => 'verify@example.com',
            'password' => 'Str0ngPassw0rd',
            'password_confirmation' => 'Str0ngPassw0rd',
        ])->assertCreated();

        $user = User::where('email', 'verify@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_signed_link_verifies_the_email_and_redirects_to_the_frontend(): void
    {
        $user = $this->unverifiedUser();
        Notification::fake();
        $user->sendEmailVerificationNotification();

        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function ($notification) use ($user, &$url) {
            $url = $notification->toMail($user)->actionUrl;

            return true;
        });

        $this->get($url)->assertRedirect(config('asclevia.frontend_url').'/email-verified');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_with_a_wrong_hash_is_rejected(): void
    {
        $user = $this->unverifiedUser();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => 'wrong']);

        $this->getJson($url)->assertStatus(403)->assertJsonPath('code', 'forbidden');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unsigned_link_is_rejected(): void
    {
        $user = $this->unverifiedUser();
        $hash = sha1($user->email);

        $this->getJson("/api/v1/auth/email/verify/{$user->id}/{$hash}")->assertStatus(403);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_link_is_rejected(): void
    {
        $user = $this->unverifiedUser();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);

        $this->travel(2)->hours();

        $this->getJson($url)->assertStatus(403);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resend_sends_a_new_email_to_unverified_users(): void
    {
        $user = $this->unverifiedUser();
        Notification::fake();

        $this->withToken($user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/email/resend')->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_resend_does_nothing_for_verified_users(): void
    {
        $user = User::factory()->create(['organisation_id' => Organisation::factory()->create()->id]);
        Notification::fake();

        $this->withToken($user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/email/resend')
            ->assertOk()->assertJsonPath('message', 'Email is already verified.');

        Notification::assertNothingSent();
    }

    public function test_resend_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/email/resend')->assertStatus(401);
    }
}

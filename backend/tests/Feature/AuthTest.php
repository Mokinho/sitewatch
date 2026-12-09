<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_sends_a_verification_email_instead_of_a_token(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Faiq',
            'email' => 'faiq@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])
            ->assertCreated()
            ->assertJsonPath('verification_required', true)
            ->assertJsonMissingPath('token');

        $user = User::where('email', 'faiq@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_an_unverified_user_cannot_log_in(): void
    {
        User::factory()->unverified()->create(['email' => 'new@example.com', 'password' => 'secret-pass']);

        $this->postJson('/api/login', ['email' => 'new@example.com', 'password' => 'secret-pass'])
            ->assertForbidden()
            ->assertJsonPath('verification_required', true);
    }

    public function test_the_signed_link_verifies_the_email_and_redirects_to_the_dashboard(): void
    {
        config(['sitewatch.frontend_url' => 'https://dash.example.com']);
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirectContains('https://dash.example.com/#/login?verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_a_tampered_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get("/api/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_sends_a_new_link_only_to_unverified_accounts(): void
    {
        Notification::fake();
        $pending = User::factory()->unverified()->create(['email' => 'pending@example.com']);
        $done = User::factory()->create(['email' => 'done@example.com']);

        $this->postJson('/api/email/resend', ['email' => 'pending@example.com'])->assertOk();
        $this->postJson('/api/email/resend', ['email' => 'done@example.com'])->assertOk();
        $this->postJson('/api/email/resend', ['email' => 'nobody@example.com'])->assertOk();

        Notification::assertSentTo($pending, VerifyEmail::class);
        Notification::assertNotSentTo($done, VerifyEmail::class);
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'faiq@example.com']);

        $this->postJson('/api/login', ['email' => 'faiq@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_login_returns_a_token_that_works(): void
    {
        User::factory()->create(['email' => 'faiq@example.com', 'password' => 'secret-pass']);

        $token = $this->postJson('/api/login', ['email' => 'faiq@example.com', 'password' => 'secret-pass'])
            ->assertOk()
            ->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'faiq@example.com');
    }

    public function test_protected_routes_need_a_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/sites')->assertUnauthorized();
    }
}

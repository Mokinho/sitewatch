<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_and_receives_a_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Faiq',
            'email' => 'faiq@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])
            ->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $this->assertDatabaseHas('users', ['email' => 'faiq@example.com']);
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

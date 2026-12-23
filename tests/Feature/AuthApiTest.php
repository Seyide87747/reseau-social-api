<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_access_me_and_logout(): void
    {
        $register = $this->postJson('/api/register', [
            'username' => 'loic',
            'email' => 'loic@example.com',
            'password' => 'password123',
        ]);

        $register->assertCreated()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'username', 'email', 'bio', 'photoUrl', 'createdAt'],
            ])
            ->assertJsonPath('user.username', 'loic');

        $login = $this->postJson('/api/login', [
            'email' => 'loic@example.com',
            'password' => 'password123',
        ]);

        $login->assertOk()
            ->assertJsonStructure(['token', 'user']);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('username', 'loic')
            ->assertJsonPath('email', 'loic@example.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Déconnecté.');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'secret1234',
        ]);

        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'mauvais-mdp',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Email ou mot de passe incorrect.');
    }

    public function test_register_validates_fields_and_uniqueness(): void
    {
        User::factory()->create([
            'username' => 'loic',
            'email' => 'loic@example.com',
        ]);

        $this->postJson('/api/register', [
            'username' => 'loic',
            'email' => 'loic@example.com',
            'password' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'email', 'password']);
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/posts')->assertUnauthorized();
    }
}

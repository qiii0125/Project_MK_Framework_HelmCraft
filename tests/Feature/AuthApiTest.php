<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_sanctum_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name'     => 'QA Engineer',
            'email'    => 'qa@helmcraft.test',
            'password' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email'],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'qa@helmcraft.test']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@helmcraft.test']);

        $response = $this->postJson('/api/register', [
            'name'     => 'Duplicate User',
            'email'    => 'dup@helmcraft.test',
            'password' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_returns_401_on_wrong_password_and_200_on_valid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'admin@helmcraft.test',
            'password' => Hash::make('password123'),
        ]);

        $this->postJson('/api/login', [
            'email'    => 'admin@helmcraft.test',
            'password' => 'wrong-pass',
        ])->assertStatus(401);

        $this->postJson('/api/login', [
            'email'    => 'admin@helmcraft.test',
            'password' => 'password123',
        ])->assertStatus(200)
          ->assertJsonStructure(['access_token', 'token_type', 'user']);
    }

    public function test_me_and_logout_require_valid_bearer_token(): void
    {
        $this->getJson('/api/me')->assertStatus(401);

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', $user->email);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_endpoint_enforces_rate_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'email'    => 'unknown@helmcraft.test',
                'password' => 'wrong-pass',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email'    => 'unknown@helmcraft.test',
            'password' => 'wrong-pass',
        ])->assertStatus(429);
    }
}

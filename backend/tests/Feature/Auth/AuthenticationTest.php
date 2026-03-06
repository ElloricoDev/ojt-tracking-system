<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_logout(): void
    {
        $role = Role::query()->create(['name' => 'student']);

        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'student@test.local',
            'password' => 'password123',
            'email_verified_at' => now(),
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
            'device_name' => 'phpunit',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);

        $token = $loginResponse->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $role = Role::query()->create(['name' => 'student']);

        User::factory()->create([
            'role_id' => $role->id,
            'email' => 'student@test.local',
            'password' => 'password123',
            'email_verified_at' => now(),
        ]);

        $this->postJson('/api/login', [
            'email' => 'student@test.local',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }
}

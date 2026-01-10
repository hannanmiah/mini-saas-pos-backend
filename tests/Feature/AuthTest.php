<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create(['activated_at' => now()]);
    $this->withHeader('X-Tenant-ID', $this->tenant->id);
});

describe('register', function () {
    test('can register a new user', function () {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'tenant_id' => $this->tenant->id,
            'role' => 'staff',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['user', 'token']);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'tenant_id' => $this->tenant->id,
        ]);
    });

});

describe('login', function () {
    test('can login with valid credentials', function () {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password'),
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['user', 'token']);
    });

    test('cannot login with invalid credentials', function () {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password'),
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('cannot login if tenant is inactive', function () {
        $inactiveTenant = Tenant::factory()->create(['activated_at' => null]);
        $user = User::factory()->create([
            'tenant_id' => $inactiveTenant->id,
            'password' => Hash::make('password'),
        ]);

        $response = $this->withHeader('X-Tenant-ID', $inactiveTenant->id)
            ->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Tenant is not active']);
    });

});

describe('logout', function () {
    test('can logout successfully', function () {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/auth/logout');

        $response->assertStatus(Response::HTTP_NO_CONTENT);

        // Assert the token is deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    });
});


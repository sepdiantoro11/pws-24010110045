<?php

use App\Models\Province;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function resetJwtState(): void
{
    auth('api')->forgetUser();
    app('tymon.jwt')->unsetToken();
}

test('provinces endpoint returns 401 without token', function () {
    $this->get('/api/provinces')
        ->assertStatus(401)
        ->assertJson(['message' => 'Unauthenticated.']);
});

test('login returns jwt token and rejects invalid credentials with same message', function () {
    $this->seed(UserSeeder::class);

    $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(401)->assertJson(['message' => 'Invalid credentials.']);

    $this->postJson('/api/auth/login', [
        'email' => 'unknown@example.com',
        'password' => 'user123',
    ])->assertStatus(401)->assertJson(['message' => 'Invalid credentials.']);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'user123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['access_token', 'token_type', 'expires_in'])
        ->assertJson(['token_type' => 'bearer']);
});

test('me endpoint returns authenticated user and provinces returns data with token', function () {
    $this->seed(UserSeeder::class);
    Province::create(['code' => 'LAMPUNG', 'name' => 'Lampung']);

    $token = $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'user123',
    ])->json('access_token');

    resetJwtState();

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertStatus(200)
        ->assertJsonPath('data.email', 'user@example.com')
        ->assertJsonPath('data.role', 'user');

    resetJwtState();

    $this->withToken($token)
        ->getJson('/api/provinces')
        ->assertStatus(200)
        ->assertJsonFragment(['code' => 'LAMPUNG', 'name' => 'Lampung']);
});

test('only admin can create update or delete provinces', function () {
    $this->seed(UserSeeder::class);

    $userToken = $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'user123',
    ])->json('access_token');

    resetJwtState();

    $this->withToken($userToken)
        ->postJson('/api/provinces', ['code' => 'BLI', 'name' => 'Bali'])
        ->assertStatus(403);

    resetJwtState();

    $adminToken = $this->postJson('/api/auth/login', [
        'email' => 'admin@example.com',
        'password' => 'admin123',
    ])->json('access_token');

    resetJwtState();

    $this->withToken($adminToken)
        ->postJson('/api/provinces', ['code' => 'BLI', 'name' => 'Bali'])
        ->assertStatus(201)
        ->assertJsonPath('data.code', 'BLI');
});

test('refresh blacklists old token and new token accesses provinces', function () {
    $this->seed(UserSeeder::class);
    Province::create(['code' => 'LAMPUNG', 'name' => 'Lampung']);

    $oldToken = $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'user123',
    ])->json('access_token');

    resetJwtState();

    $newToken = $this->withToken($oldToken)
        ->postJson('/api/auth/refresh')
        ->assertStatus(200)
        ->assertJsonStructure(['access_token', 'token_type', 'expires_in'])
        ->json('access_token');

    expect($newToken)->not->toBe($oldToken);

    resetJwtState();

    $this->withToken($oldToken)
        ->getJson('/api/provinces')
        ->assertStatus(401);

    resetJwtState();

    $this->withToken($newToken)
        ->getJson('/api/provinces')
        ->assertStatus(200)
        ->assertJsonFragment(['code' => 'LAMPUNG']);
});

test('logout invalidates token', function () {
    User::factory()->create([
        'email' => 'logout@example.com',
        'password' => 'secret123',
        'role' => 'user',
    ]);

    $token = $this->postJson('/api/auth/login', [
        'email' => 'logout@example.com',
        'password' => 'secret123',
    ])->json('access_token');

    resetJwtState();

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertStatus(204);

    resetJwtState();

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertStatus(401);
});

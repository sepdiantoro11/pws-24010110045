<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function clearJwtState(): void
{
    auth('api')->forgetUser();
    app('tymon.jwt')->unsetToken();
}

function issueTokenFor(object $test, string $email, string $password): string
{
    clearJwtState();

    $token = $test->postJson('/api/auth/login', [
        'email' => $email,
        'password' => $password,
    ])->assertStatus(200)->json('access_token');

    clearJwtState();

    return $token;
}

test('database seeder seeds operator user and role is not mass assignable', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@example.com')->first();
    $operator = User::where('email', 'operator@example.com')->first();
    $user = User::where('email', 'user@example.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe('admin')
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->isOperator())->toBeFalse()
        ->and($operator)->not->toBeNull()
        ->and($operator->role)->toBe('operator')
        ->and($operator->isOperator())->toBeTrue()
        ->and($operator->isAdmin())->toBeFalse()
        ->and($user)->not->toBeNull()
        ->and($user->role)->toBe('user')
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->isOperator())->toBeFalse();

    $created = User::create([
        'name' => 'Intruder',
        'email' => 'intruder@example.com',
        'password' => 'secret123',
        'role' => 'admin',
    ]);
    $created->refresh();

    expect($created->role)->toBe('user');
});

test('all city and district endpoints return 401 without token or with invalid token', function () {
    $this->seed(DatabaseSeeder::class);
    $province = Province::firstOrFail();
    $city = City::firstOrFail();
    $district = District::firstOrFail();

    $requests = [
        ['GET', '/api/cities'],
        ['GET', "/api/provinces/{$province->id}/cities"],
        ['GET', "/api/cities/{$city->id}"],
        ['POST', '/api/cities'],
        ['PUT', "/api/cities/{$city->id}"],
        ['PATCH', "/api/cities/{$city->id}"],
        ['DELETE', "/api/cities/{$city->id}"],
        ['POST', "/api/cities/{$city->id}/restore"],
        ['GET', '/api/districts'],
        ['GET', "/api/cities/{$city->id}/districts"],
        ['GET', "/api/districts/{$district->id}"],
        ['POST', '/api/districts'],
        ['PUT', "/api/districts/{$district->id}"],
        ['PATCH', "/api/districts/{$district->id}"],
        ['DELETE', "/api/districts/{$district->id}"],
        ['POST', "/api/districts/{$district->id}/restore"],
    ];

    foreach ($requests as [$method, $uri]) {
        clearJwtState();
        $this->json($method, $uri)
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);

        clearJwtState();
        $this->withToken('invalid.jwt.token')
            ->json($method, $uri)
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }
});

test('user role can read all region endpoints but receives 403 on write and restore without changing data', function () {
    $this->seed(DatabaseSeeder::class);
    $province = Province::where('code', 'LAMPUNG')->firstOrFail();
    $city = City::firstOrFail();
    $district = District::firstOrFail();

    $userToken = issueTokenFor($this, 'user@example.com', 'user123');

    $this->withToken($userToken)->getJson('/api/provinces')->assertStatus(200);
    clearJwtState();
    $this->withToken($userToken)->getJson('/api/cities')->assertStatus(200);
    clearJwtState();
    $this->withToken($userToken)->getJson("/api/provinces/{$province->id}/cities")->assertStatus(200);
    clearJwtState();
    $this->withToken($userToken)->getJson("/api/cities/{$city->id}")->assertStatus(200);
    clearJwtState();
    $this->withToken($userToken)->getJson('/api/districts')->assertStatus(200);
    clearJwtState();
    $this->withToken($userToken)->getJson("/api/cities/{$city->id}/districts")->assertStatus(200);
    clearJwtState();
    $this->withToken($userToken)->getJson("/api/districts/{$district->id}")->assertStatus(200);

    $cityCountBefore = City::count();
    $districtCountBefore = District::count();

    clearJwtState();
    $this->withToken($userToken)
        ->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => '99.01',
            'name' => 'Kota Terlarang',
        ])
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($userToken)
        ->patchJson("/api/cities/{$city->id}", ['name' => 'Diubah User'])
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($userToken)
        ->deleteJson("/api/cities/{$city->id}")
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($userToken)
        ->postJson('/api/districts', [
            'city_id' => $city->id,
            'code' => '99.01.01',
            'name' => 'Kecamatan Terlarang',
        ])
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($userToken)
        ->patchJson("/api/districts/{$district->id}", ['name' => 'Diubah User'])
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($userToken)
        ->deleteJson("/api/districts/{$district->id}")
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    expect(City::count())->toBe($cityCountBefore)
        ->and(District::count())->toBe($districtCountBefore)
        ->and($city->fresh()->name)->not->toBe('Diubah User')
        ->and($district->fresh()->name)->not->toBe('Diubah User');
});

test('operator can manage cities and districts but is forbidden on provinces and restore', function () {
    $this->seed(DatabaseSeeder::class);
    $province = Province::where('code', 'LAMPUNG')->firstOrFail();

    $operatorToken = issueTokenFor($this, 'operator@example.com', 'operator123');

    // Operator forbidden on provinces write
    $this->withToken($operatorToken)
        ->postJson('/api/provinces', ['code' => 'JKT', 'name' => 'DKI Jakarta'])
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($operatorToken)
        ->patchJson("/api/provinces/{$province->id}", ['name' => 'Changed'])
        ->assertStatus(403);

    clearJwtState();
    $this->withToken($operatorToken)
        ->deleteJson("/api/provinces/{$province->id}")
        ->assertStatus(403);

    // Operator can create, update, and delete city
    clearJwtState();
    $cityId = $this->withToken($operatorToken)
        ->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => '18.99',
            'name' => 'Kota Baru',
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.code', '18.99')
        ->json('data.id');

    clearJwtState();
    $this->withToken($operatorToken)
        ->putJson("/api/cities/{$cityId}", [
            'province_id' => $province->id,
            'code' => '18.99',
            'name' => 'Kota Baru Updated',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Kota Baru Updated');

    // Operator can create, update, and delete district
    clearJwtState();
    $districtId = $this->withToken($operatorToken)
        ->postJson('/api/districts', [
            'city_id' => $cityId,
            'code' => '18.99.01',
            'name' => 'Kecamatan Baru',
        ])
        ->assertStatus(201)
        ->json('data.id');

    clearJwtState();
    $this->withToken($operatorToken)
        ->patchJson("/api/districts/{$districtId}", [
            'name' => 'Kecamatan Baru Updated',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Kecamatan Baru Updated');

    clearJwtState();
    $this->withToken($operatorToken)
        ->deleteJson("/api/districts/{$districtId}")
        ->assertStatus(204);

    clearJwtState();
    $this->withToken($operatorToken)
        ->deleteJson("/api/cities/{$cityId}")
        ->assertStatus(204);

    // Operator forbidden on restore
    clearJwtState();
    $this->withToken($operatorToken)
        ->postJson("/api/cities/{$cityId}/restore")
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    clearJwtState();
    $this->withToken($operatorToken)
        ->postJson("/api/districts/{$districtId}/restore")
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    expect(City::withTrashed()->find($cityId)?->trashed())->toBeTrue()
        ->and(District::withTrashed()->find($districtId)?->trashed())->toBeTrue();
});

test('admin can restore soft deleted cities and districts and handle 403 404 409 rules', function () {
    $this->seed(DatabaseSeeder::class);

    $adminToken = issueTokenFor($this, 'admin@example.com', 'admin123');
    $userToken = issueTokenFor($this, 'user@example.com', 'user123');

    // Create province, city, district as admin
    $provinceId = $this->withToken($adminToken)
        ->postJson('/api/provinces', ['code' => 'TESTP', 'name' => 'Provinsi Uji'])
        ->assertStatus(201)
        ->json('data.id');

    clearJwtState();
    $cityId = $this->withToken($adminToken)
        ->postJson('/api/cities', [
            'province_id' => $provinceId,
            'code' => '99.99',
            'name' => 'Kota Uji',
        ])
        ->assertStatus(201)
        ->json('data.id');

    clearJwtState();
    $districtId = $this->withToken($adminToken)
        ->postJson('/api/districts', [
            'city_id' => $cityId,
            'code' => '99.99.01',
            'name' => 'Kecamatan Uji',
        ])
        ->assertStatus(201)
        ->json('data.id');

    // Tugas 1 & 2 rules for admin: 409 when deleting non-empty parent, 422 on invalid input
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson('/api/cities', [])
        ->assertStatus(422);

    clearJwtState();
    $this->withToken($adminToken)
        ->deleteJson("/api/cities/{$cityId}")
        ->assertStatus(409)
        ->assertJson(['message' => 'City still has districts.']);

    clearJwtState();
    $this->withToken($adminToken)
        ->deleteJson("/api/provinces/{$provinceId}")
        ->assertStatus(409)
        ->assertJson(['message' => 'Province still has cities.']);

    // Soft-delete district, city, and province in order
    clearJwtState();
    $this->withToken($adminToken)->deleteJson("/api/districts/{$districtId}")->assertStatus(204);
    clearJwtState();
    $this->withToken($adminToken)->deleteJson("/api/cities/{$cityId}")->assertStatus(204);
    clearJwtState();
    $this->withToken($adminToken)->deleteJson("/api/provinces/{$provinceId}")->assertStatus(204);

    // User gets 403 on restore
    clearJwtState();
    $this->withToken($userToken)
        ->postJson("/api/cities/{$cityId}/restore")
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.']);

    // Admin gets 409 when restoring city while province is deleted
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson("/api/cities/{$cityId}/restore")
        ->assertStatus(409)
        ->assertJson(['message' => 'Province is deleted.']);

    expect(City::withTrashed()->find($cityId)?->trashed())->toBeTrue();

    // Restore province directly so we can test restoring city and district
    Province::onlyTrashed()->findOrFail($provinceId)->restore();

    // Admin still gets 409 when restoring district while city is deleted
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson("/api/districts/{$districtId}/restore")
        ->assertStatus(409)
        ->assertJson(['message' => 'City is deleted.']);

    expect(District::withTrashed()->find($districtId)?->trashed())->toBeTrue();

    // Admin restores city (200)
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson("/api/cities/{$cityId}/restore")
        ->assertStatus(200)
        ->assertJsonPath('data.id', $cityId)
        ->assertJsonPath('data.province_id', $provinceId)
        ->assertJsonPath('data.code', '99.99')
        ->assertJsonPath('data.name', 'Kota Uji');

    expect(City::find($cityId))->not->toBeNull();

    // Repeating restore on already-active city returns 404 Data not found.
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson("/api/cities/{$cityId}/restore")
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);

    // Admin restores district now that city is active (200)
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson("/api/districts/{$districtId}/restore")
        ->assertStatus(200)
        ->assertJsonPath('data.id', $districtId)
        ->assertJsonPath('data.city_id', $cityId)
        ->assertJsonPath('data.code', '99.99.01')
        ->assertJsonPath('data.name', 'Kecamatan Uji');

    expect(District::find($districtId))->not->toBeNull();

    // Repeating restore on already-active district or non-existent ID returns 404 Data not found.
    clearJwtState();
    $this->withToken($adminToken)
        ->postJson("/api/districts/{$districtId}/restore")
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);

    clearJwtState();
    $this->withToken($adminToken)
        ->postJson('/api/cities/999999/restore')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);

    clearJwtState();
    $this->withToken($adminToken)
        ->postJson('/api/districts/999999/restore')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

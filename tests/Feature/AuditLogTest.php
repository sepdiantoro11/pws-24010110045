<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\CitySeeder;
use Database\Seeders\DistrictSeeder;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_created_updated_deleted_province_tercatat_di_audit_log(): void
    {
        $log = $this->captureLog('audit');

        $createResponse = $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'BLI', 'name' => 'Bali'])
            ->assertCreated();

        $provinceId = $createResponse->json('data.id');
        $requestId = $createResponse->headers->get('X-Request-Id');

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/provinces/{$provinceId}", ['name' => 'Provinsi Bali'])
            ->assertOk();

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$provinceId}")
            ->assertNoContent();

        $lines = $this->logLines($log);
        $this->assertCount(3, $lines);

        $this->assertSame('province.created', $lines[0]['message']);
        $this->assertSame($this->admin->id, $lines[0]['context']['user_id']);
        $this->assertSame($provinceId, $lines[0]['context']['id']);
        $this->assertSame([
            'code' => ['old' => null, 'new' => 'BLI'],
            'name' => ['old' => null, 'new' => 'Bali'],
        ], $lines[0]['context']['changes']);
        $this->assertSame($requestId, $lines[0]['extra']['request_id'] ?? null);

        $this->assertSame('province.updated', $lines[1]['message']);
        $this->assertSame([
            'name' => ['old' => 'Bali', 'new' => 'Provinsi Bali'],
        ], $lines[1]['context']['changes']);

        $this->assertSame('province.deleted', $lines[2]['message']);
        $this->assertSame([
            'code' => ['old' => 'BLI', 'new' => null],
            'name' => ['old' => 'Provinsi Bali', 'new' => null],
        ], $lines[2]['context']['changes']);

        foreach ($lines as $line) {
            foreach (['id', 'created_at', 'updated_at', 'deleted_at'] as $excluded) {
                $this->assertArrayNotHasKey($excluded, $line['context']['changes']);
            }
        }
    }

    public function test_perubahan_city_tercatat_di_audit_log(): void
    {
        $province = Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        $log = $this->captureLog('audit');

        $cityId = $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $province->id,
                'code' => '52.71',
                'name' => 'Mataram',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/cities/{$cityId}", ['name' => 'Kota Mataram'])
            ->assertOk();

        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$cityId}")
            ->assertNoContent();

        $lines = $this->logLines($log);
        $this->assertCount(3, $lines);

        $this->assertSame('city.created', $lines[0]['message']);
        $this->assertSame($this->operator->id, $lines[0]['context']['user_id']);
        $this->assertSame($cityId, $lines[0]['context']['id']);
        $this->assertSame([
            'province_id' => ['old' => null, 'new' => $province->id],
            'code' => ['old' => null, 'new' => '52.71'],
            'name' => ['old' => null, 'new' => 'Mataram'],
        ], $lines[0]['context']['changes']);

        $this->assertSame('city.updated', $lines[1]['message']);
        $this->assertSame([
            'name' => ['old' => 'Mataram', 'new' => 'Kota Mataram'],
        ], $lines[1]['context']['changes']);

        $this->assertSame('city.deleted', $lines[2]['message']);
        $this->assertSame([
            'province_id' => ['old' => $province->id, 'new' => null],
            'code' => ['old' => '52.71', 'new' => null],
            'name' => ['old' => 'Kota Mataram', 'new' => null],
        ], $lines[2]['context']['changes']);
    }

    public function test_perubahan_district_tercatat_di_audit_log(): void
    {
        $province = Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);
        $log = $this->captureLog('audit');

        $districtId = $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $city->id,
                'code' => '52.71.05',
                'name' => 'Selaparang',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/districts/{$districtId}", ['name' => 'Kecamatan Selaparang'])
            ->assertOk();

        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/districts/{$districtId}")
            ->assertNoContent();

        $lines = $this->logLines($log);
        $this->assertCount(3, $lines);

        $this->assertSame('district.created', $lines[0]['message']);
        $this->assertSame([
            'city_id' => ['old' => null, 'new' => $city->id],
            'code' => ['old' => null, 'new' => '52.71.05'],
            'name' => ['old' => null, 'new' => 'Selaparang'],
        ], $lines[0]['context']['changes']);

        $this->assertSame('district.updated', $lines[1]['message']);
        $this->assertSame([
            'name' => ['old' => 'Selaparang', 'new' => 'Kecamatan Selaparang'],
        ], $lines[1]['context']['changes']);

        $this->assertSame('district.deleted', $lines[2]['message']);
        $this->assertSame([
            'city_id' => ['old' => $city->id, 'new' => null],
            'code' => ['old' => '52.71.05', 'new' => null],
            'name' => ['old' => 'Kecamatan Selaparang', 'new' => null],
        ], $lines[2]['context']['changes']);
    }

    public function test_restore_city_dan_district_menulis_tepat_satu_baris_restored(): void
    {
        $province = Province::create(['code' => 'LAMPUNG', 'name' => 'Lampung']);
        $city = City::create(['province_id' => $province->id, 'code' => '18.71', 'name' => 'Bandar Lampung']);
        $district = District::create(['city_id' => $city->id, 'code' => '18.71.01', 'name' => 'Kedaton']);

        $district->delete();
        $city->delete();

        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertOk();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertCount(2, $lines);

        $this->assertSame('city.restored', $lines[0]['message']);
        $this->assertSame($this->admin->id, $lines[0]['context']['user_id']);
        $this->assertSame([
            'province_id' => ['old' => null, 'new' => $province->id],
            'code' => ['old' => null, 'new' => '18.71'],
            'name' => ['old' => null, 'new' => 'Bandar Lampung'],
        ], $lines[0]['context']['changes']);

        $this->assertSame('district.restored', $lines[1]['message']);
        $this->assertSame($this->admin->id, $lines[1]['context']['user_id']);
        $this->assertSame([
            'city_id' => ['old' => null, 'new' => $city->id],
            'code' => ['old' => null, 'new' => '18.71.01'],
            'name' => ['old' => null, 'new' => 'Kedaton'],
        ], $lines[1]['context']['changes']);
    }

    public function test_request_ditolak_tidak_menulis_audit_log(): void
    {
        $province = Province::create(['code' => 'LAMPUNG', 'name' => 'Lampung']);
        $city = City::create(['province_id' => $province->id, 'code' => '18.71', 'name' => 'Bandar Lampung']);

        $log = $this->captureLog('audit');

        // 403 Forbidden
        $this->actingAs($this->user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $province->id,
                'code' => '18.72',
                'name' => 'Metro',
            ])
            ->assertForbidden();

        // 409 Conflict
        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$province->id}")
            ->assertStatus(409);

        // 422 Unprocessable
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [])
            ->assertUnprocessable();

        $this->assertSame([], $this->logLines($log));
    }

    public function test_seeder_tidak_menulis_audit_log_dan_perubahan_tanpa_login_bernilai_user_null(): void
    {
        $log = $this->captureLog('audit');

        $this->seed([
            ProvinceSeeder::class,
            CitySeeder::class,
            DistrictSeeder::class,
        ]);

        $this->assertSame([], $this->logLines($log));

        $province = Province::create(['code' => 'JKT', 'name' => 'DKI Jakarta']);

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('province.created', $lines[0]['message']);
        $this->assertNull($lines[0]['context']['user_id']);
        $this->assertSame($province->id, $lines[0]['context']['id']);
    }
}

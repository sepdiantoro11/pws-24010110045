<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictApiTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    private District $district;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $this->province = Province::create(['code' => 'LAMPUNG', 'name' => 'Lampung']);
        $this->city = City::create([
            'province_id' => $this->province->id,
            'code' => '18.71',
            'name' => 'Bandar Lampung',
        ]);
        $this->district = District::create([
            'city_id' => $this->city->id,
            'code' => '18.71.01',
            'name' => 'Kedaton',
        ]);
    }

    public function test_tamu_tanpa_token_ditolak_mengakses_endpoint_district(): void
    {
        $this->getJson('/api/districts')->assertUnauthorized();
        $this->getJson("/api/cities/{$this->city->id}/districts")->assertUnauthorized();
        $this->getJson("/api/districts/{$this->district->id}")->assertUnauthorized();
        $this->postJson('/api/districts', [])->assertUnauthorized();
        $this->putJson("/api/districts/{$this->district->id}", [])->assertUnauthorized();
        $this->patchJson("/api/districts/{$this->district->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/districts/{$this->district->id}")->assertUnauthorized();
    }

    public function test_user_bisa_melihat_daftar_detail_dan_kecamatan_per_kota(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson('/api/districts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', '18.71.01');

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$this->city->id}/districts")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->user, 'api')
            ->getJson("/api/districts/{$this->district->id}")
            ->assertOk()
            ->assertJsonPath('data.city.code', '18.71');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/districts/999999')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);
    }

    public function test_user_biasa_tidak_boleh_menambah_mengubah_atau_menghapus_district(): void
    {
        $this->actingAs($this->user, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '18.71.02',
                'name' => 'Sukarame',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->putJson("/api/districts/{$this->district->id}", [
                'city_id' => $this->city->id,
                'code' => '18.71.01',
                'name' => 'Diubah User',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->patchJson("/api/districts/{$this->district->id}", ['name' => 'Diubah User'])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->deleteJson("/api/districts/{$this->district->id}")
            ->assertForbidden();
    }

    public function test_operator_bisa_menambah_mengubah_dan_menghapus_district(): void
    {
        $created = $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '18.71.02',
                'name' => 'Sukarame',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '18.71.02');

        $districtId = $created->json('data.id');

        $this->actingAs($this->operator, 'api')
            ->putJson("/api/districts/{$districtId}", [
                'city_id' => $this->city->id,
                'code' => '18.71.02',
                'name' => 'Kecamatan Sukarame',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kecamatan Sukarame');

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/districts/{$districtId}", ['name' => 'Sukarame Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sukarame Baru');

        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/districts/{$districtId}")
            ->assertNoContent();

        $this->assertSoftDeleted('districts', ['id' => $districtId]);
    }

    public function test_validasi_district_gagal_dibalas_422(): void
    {
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['city_id', 'code', 'name']);

        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '18.71.01',
                'name' => 'Duplikat',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }
}

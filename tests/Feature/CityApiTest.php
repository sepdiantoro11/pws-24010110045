<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $this->province = Province::create(['code' => 'LAMPUNG', 'name' => 'Lampung']);
        $this->city = City::create([
            'province_id' => $this->province->id,
            'code' => '18.71',
            'name' => 'Bandar Lampung',
        ]);
    }

    public function test_tamu_tanpa_token_ditolak_mengakses_endpoint_city(): void
    {
        $this->getJson('/api/cities')->assertUnauthorized();
        $this->getJson("/api/provinces/{$this->province->id}/cities")->assertUnauthorized();
        $this->getJson("/api/cities/{$this->city->id}")->assertUnauthorized();
        $this->postJson('/api/cities', [])->assertUnauthorized();
        $this->putJson("/api/cities/{$this->city->id}", [])->assertUnauthorized();
        $this->patchJson("/api/cities/{$this->city->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/cities/{$this->city->id}")->assertUnauthorized();
    }

    public function test_user_bisa_melihat_daftar_detail_dan_kota_per_provinsi(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', '18.71');

        $this->actingAs($this->user, 'api')
            ->getJson("/api/provinces/{$this->province->id}/cities")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$this->city->id}")
            ->assertOk()
            ->assertJsonPath('data.province.code', 'LAMPUNG');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities/999999')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);
    }

    public function test_user_biasa_tidak_boleh_menambah_mengubah_atau_menghapus_city(): void
    {
        $this->actingAs($this->user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '18.72',
                'name' => 'Metro',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->putJson("/api/cities/{$this->city->id}", [
                'province_id' => $this->province->id,
                'code' => '18.71',
                'name' => 'Diubah User',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->patchJson("/api/cities/{$this->city->id}", ['name' => 'Diubah User'])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertForbidden();
    }

    public function test_operator_dan_admin_bisa_menambah_mengubah_dan_menghapus_city(): void
    {
        $created = $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '18.72',
                'name' => 'Metro',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '18.72');

        $cityId = $created->json('data.id');

        $this->actingAs($this->operator, 'api')
            ->putJson("/api/cities/{$cityId}", ['name' => 'Tanpa Field Wajib'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['province_id', 'code']);

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/cities/{$cityId}", ['name' => 'Kota Metro'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kota Metro');

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/cities/{$cityId}")
            ->assertNoContent();

        $this->assertSoftDeleted('cities', ['id' => $cityId]);
    }

    public function test_hapus_city_atau_province_yang_masih_memiliki_turunan_ditolak_409(): void
    {
        District::create([
            'city_id' => $this->city->id,
            'code' => '18.71.01',
            'name' => 'Kedaton',
        ]);

        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertStatus(409)
            ->assertJson(['message' => 'City still has districts.']);

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$this->province->id}")
            ->assertStatus(409)
            ->assertJson(['message' => 'Province still has cities.']);
    }
}

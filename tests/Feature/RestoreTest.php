<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    private District $district;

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
        $this->district = District::create([
            'city_id' => $this->city->id,
            'code' => '18.71.01',
            'name' => 'Kedaton',
        ]);
    }

    public function test_tamu_user_dan_operator_tidak_boleh_memulihkan_city_atau_district(): void
    {
        $this->district->delete();
        $this->city->delete();

        $this->postJson("/api/cities/{$this->city->id}/restore")->assertUnauthorized();
        $this->postJson("/api/districts/{$this->district->id}/restore")->assertUnauthorized();

        $this->actingAs($this->user, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertForbidden();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertForbidden();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertForbidden();
    }

    public function test_admin_bisa_memulihkan_city_dan_district_yang_terhapus(): void
    {
        $this->district->delete();
        $this->city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.code', '18.71');

        $this->assertNotSoftDeleted('cities', ['id' => $this->city->id]);

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.code', '18.71.01');

        $this->assertNotSoftDeleted('districts', ['id' => $this->district->id]);
    }

    public function test_restore_ditolak_409_jika_induk_masih_terhapus(): void
    {
        $this->district->delete();
        $this->city->delete();
        $this->province->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertStatus(409)
            ->assertJson(['message' => 'Province is deleted.']);

        $this->province->restore();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertStatus(409)
            ->assertJson(['message' => 'City is deleted.']);
    }

    public function test_restore_data_aktif_atau_tidak_ada_dibalas_404(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities/999999/restore')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts/999999/restore')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);
    }
}

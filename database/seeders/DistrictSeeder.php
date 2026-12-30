<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lampungSelatan = City::where('code', '18.01')->firstOrFail();
        $pringsewu = City::where('code', '18.10')->firstOrFail();
        $bandarLampung = City::where('code', '18.71')->firstOrFail();
        $metro = City::where('code', '18.72')->firstOrFail();

        District::create([
            'city_id' => $lampungSelatan->id,
            'code' => '18.01.04',
            'name' => 'Natar',
        ]);
        District::create([
            'city_id' => $lampungSelatan->id,
            'code' => '18.01.06',
            'name' => 'Kalianda',
        ]);

        District::create([
            'city_id' => $pringsewu->id,
            'code' => '18.10.01',
            'name' => 'Pringsewu',
        ]);
        District::create([
            'city_id' => $pringsewu->id,
            'code' => '18.10.02',
            'name' => 'Gading Rejo',
        ]);

        District::create([
            'city_id' => $bandarLampung->id,
            'code' => '18.71.01',
            'name' => 'Kedaton',
        ]);
        District::create([
            'city_id' => $bandarLampung->id,
            'code' => '18.71.02',
            'name' => 'Sukarame',
        ]);

        District::create([
            'city_id' => $metro->id,
            'code' => '18.72.01',
            'name' => 'Metro Pusat',
        ]);
        District::create([
            'city_id' => $metro->id,
            'code' => '18.72.02',
            'name' => 'Metro Utara',
        ]);
    }
}

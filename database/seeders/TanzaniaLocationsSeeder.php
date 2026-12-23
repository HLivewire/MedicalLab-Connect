<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Region;
use Illuminate\Database\Seeder;

class TanzaniaLocationsSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            'Dar es Salaam' => ['Ilala', 'Kinondoni', 'Temeke', 'Ubungo', 'Kigamboni'],
            'Arusha' => ['Arusha City', 'Arusha DC', 'Meru', 'Karatu', 'Monduli'],
            'Dodoma' => ['Dodoma City', 'Chamwino', 'Kondoa', 'Mpwapwa', 'Kongwa'],
            'Mwanza' => ['Nyamagana', 'Ilemela', 'Sengerema', 'Magu', 'Misungwi'],
            'Kilimanjaro' => ['Moshi Municipal', 'Moshi DC', 'Hai', 'Rombo', 'Same'],
            'Mbeya' => ['Mbeya City', 'Mbeya DC', 'Rungwe', 'Kyela', 'Mbarali'],
            'Morogoro' => ['Morogoro Municipal', 'Kilosa', 'Kilombero', 'Mvomero', 'Ulanga'],
            'Tanga' => ['Tanga City', 'Korogwe', 'Lushoto', 'Muheza', 'Pangani'],
            'Iringa' => ['Iringa Municipal', 'Iringa DC', 'Mufindi', 'Kilolo'],
            'Kagera' => ['Bukoba Municipal', 'Muleba', 'Karagwe', 'Ngara', 'Biharamulo'],
            'Tabora' => ['Tabora Municipal', 'Nzega', 'Igunga', 'Urambo'],
            'Kigoma' => ['Kigoma Ujiji', 'Kasulu', 'Kibondo', 'Kakonko'],
            'Shinyanga' => ['Shinyanga Municipal', 'Kahama', 'Kishapu'],
            'Mtwara' => ['Mtwara Mikindani', 'Masasi', 'Newala', 'Tandahimba'],
            'Ruvuma' => ['Songea Municipal', 'Mbinga', 'Tunduru', 'Namtumbo'],
            'Mara' => ['Musoma Municipal', 'Tarime', 'Bunda', 'Serengeti'],
            'Pwani' => ['Kibaha', 'Bagamoyo', 'Kisarawe', 'Mkuranga', 'Rufiji'],
            'Lindi' => ['Lindi Municipal', 'Kilwa', 'Nachingwea', 'Ruangwa'],
            'Singida' => ['Singida Municipal', 'Manyoni', 'Iramba', 'Ikungi'],
            'Manyara' => ['Babati', 'Hanang', 'Mbulu', 'Kiteto'],
            'Rukwa' => ['Sumbawanga Municipal', 'Nkasi', 'Kalambo'],
            'Geita' => ['Geita Town', 'Chato', 'Bukombe', 'Mbogwe'],
            'Katavi' => ['Mpanda Municipal', 'Mlele', 'Tanganyika'],
            'Njombe' => ['Njombe Town', 'Makambako', 'Ludewa', 'Wangingombe'],
            'Simiyu' => ['Bariadi', 'Maswa', 'Meatu', 'Itilima'],
            'Songwe' => ['Mbozi', 'Momba', 'Ileje', 'Songwe'],
            'Mjini Magharibi' => ['Mjini', 'Magharibi A', 'Magharibi B'],
            'Kaskazini Unguja' => ['Kaskazini A', 'Kaskazini B'],
            'Kusini Unguja' => ['Kati', 'Kusini'],
            'Kaskazini Pemba' => ['Wete', 'Micheweni'],
            'Kusini Pemba' => ['Chake Chake', 'Mkoani'],
        ];

        foreach ($regions as $regionName => $districts) {
            $region = Region::firstOrCreate(['name' => $regionName]);

            foreach ($districts as $districtName) {
                District::firstOrCreate([
                    'region_id' => $region->id,
                    'name' => $districtName,
                ]);
            }
        }
    }
}

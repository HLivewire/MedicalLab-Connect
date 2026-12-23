<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            TanzaniaLocationsSeeder::class,
            LabTaxonomiesSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}

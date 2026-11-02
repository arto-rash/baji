<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ContentSeeder::class, CatalogSeeder::class, RealProductsSeeder::class, HairCareSeeder::class, DemoPeopleSeeder::class, SiteSeeder::class]);
    }
}

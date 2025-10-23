<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Terminology;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Use comprehensive transportation seeder
        $this->call([
            UserSeeder::class,
            // IndustrySectorSeeder::class,
            // VendorSeeder::class,
            // FleetTypeSeeder::class,
            // DriverSeeder::class,
            // FleetSeeder::class,
            // CustomerSeeder::class,
            // ConsigneeSeeder::class,
            // TerminologySeeder::class,
            // NewsSeeder::class,
            // ExperienceSeeder::class,
            // OrderSeeder::class,
        ]);

    }
}
//
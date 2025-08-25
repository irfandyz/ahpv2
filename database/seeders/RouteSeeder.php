<?php

namespace Database\Seeders;

use App\Models\Route;
use Illuminate\Database\Seeder;

class RouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $transportRoutes = [
            ['type' => 'LAND', 'ratio_cost' => 4000],
            ['type' => 'SEA', 'ratio_cost' => 6000],
            ['type' => 'AIR', 'ratio_cost' => 1000000],
            ['type' => 'IMPORT SEA', 'ratio_cost' => 6000],
            ['type' => 'IMPORT AIR', 'ratio_cost' => 1000000],
            ['type' => 'EXPORT SEA', 'ratio_cost' => 6000],
            ['type' => 'EXPORT AIR', 'ratio_cost' => 1000000],
            ['type' => 'WAREHOUSE / STORAGE', 'ratio_cost' => 800],
        ];

        foreach ($transportRoutes as $route) {
            $data = ['PP', 'One Way', 'Daily'];
            foreach ($data as $item) {
            Route::create([
                'code' => strtoupper(str_replace(' ', '_', $route['type'])),
                'type' => $route['type'],
                'name' => $item,
                'description' => 'Transportation route for ' . strtolower($route['type']),
                'ratio_cost' => $route['ratio_cost'],
                ]);
            }
        }
    }
}

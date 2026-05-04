<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Position;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        if (Position::query()->count() === 0) {
            $this->call(PositionSeeder::class);
        }

        $positionByName = Position::query()->pluck('id', 'name');

        $employees = [
            ['name' => 'Aulia Rahman', 'position' => 'Finance Staff', 'salary' => 6500000, 'allowance' => 850000, 'insurance' => 250000, 'status' => 'active'],
            ['name' => 'Dina Permata', 'position' => 'Payroll Officer', 'salary' => 7200000, 'allowance' => 900000, 'insurance' => 300000, 'status' => 'active'],
            ['name' => 'Rizky Hidayat', 'position' => 'Finance Supervisor', 'salary' => 9800000, 'allowance' => 1400000, 'insurance' => 450000, 'status' => 'active'],
            ['name' => 'Nadia Putri', 'position' => 'HR & GA', 'salary' => 7000000, 'allowance' => 1000000, 'insurance' => 300000, 'status' => 'active'],
            ['name' => 'Bagus Santoso', 'position' => 'Operation Staff', 'salary' => 5600000, 'allowance' => 750000, 'insurance' => 220000, 'status' => 'inactive'],
            ['name' => 'Rina Kusuma', 'position' => 'Operation Staff', 'salary' => 5900000, 'allowance' => 800000, 'insurance' => 240000, 'status' => 'active'],
        ];

        foreach ($employees as $item) {
            $positionId = $positionByName[$item['position']] ?? null;
            if (! $positionId) {
                continue;
            }

            Employee::query()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'position_id' => $positionId,
                    'salary' => $item['salary'],
                    'allowance' => $item['allowance'],
                    'insurance' => $item['insurance'],
                    'status' => $item['status'],
                ]
            );
        }
    }
}

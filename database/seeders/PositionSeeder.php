<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $positions = [
            ['name' => 'Finance Staff', 'description' => 'Mengelola input transaksi dan administrasi finance.'],
            ['name' => 'Finance Supervisor', 'description' => 'Mengawasi cashflow, AR/AP, dan approval payroll.'],
            ['name' => 'Payroll Officer', 'description' => 'Mengelola perhitungan gaji bulanan dan slip payroll.'],
            ['name' => 'HR & GA', 'description' => 'Mengelola data karyawan, benefit, dan administrasi umum.'],
            ['name' => 'Operation Staff', 'description' => 'Mendukung aktivitas operasional harian.'],
        ];

        foreach ($positions as $position) {
            Position::query()->updateOrCreate(
                ['name' => $position['name']],
                ['description' => $position['description']]
            );
        }
    }
}

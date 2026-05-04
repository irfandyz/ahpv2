<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        if (Employee::query()->count() === 0) {
            $this->call(EmployeeSeeder::class);
        }

        $employees = Employee::query()
            ->where('status', 'active')
            ->with('position')
            ->get();

        if ($employees->isEmpty()) {
            return;
        }

        $start = now()->subMonthsNoOverflow(5)->startOfMonth();

        for ($i = 0; $i < 6; $i++) {
            $period = $start->copy()->addMonthsNoOverflow($i);
            $month = (int) $period->month;
            $year = (int) $period->year;

            foreach ($employees as $employee) {
                $basicSalary = (int) $employee->salary;
                $allowance = (int) $employee->allowance;
                $insurance = (int) $employee->insurance;

                // Tambah sedikit variasi antar periode agar data realistis
                $adjustment = random_int(-150000, 250000);
                $allowanceAdjustment = random_int(-100000, 200000);

                Payroll::query()->updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'month' => $month,
                        'year' => $year,
                    ],
                    [
                        'position_id' => $employee->position_id,
                        'basic_salary' => max(0, $basicSalary + $adjustment),
                        'allowance' => max(0, $allowance + $allowanceAdjustment),
                        'insurance' => $insurance,
                        'status' => $period->lt(now()->startOfMonth()) ? 'paid' : 'draft',
                    ]
                );
            }
        }
    }
}

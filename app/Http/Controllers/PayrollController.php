<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayrollController extends Controller
{
    public function index(Request $request): Response
    {
        $month = (int) ($request->get('month') ?: now()->month);
        $year = (int) ($request->get('year') ?: now()->year);
        $status = (string) $request->get('status', '');

        $query = Payroll::query()
            ->with(['employee', 'position'])
            ->where('month', $month)
            ->where('year', $year);

        if (in_array($status, ['draft', 'paid'])) {
            $query->where('status', $status);
        }

        $payrolls = $query->orderBy('id')->paginate(20)->withQueryString();

        return Inertia::render('Payroll/Index', [
            'payrolls' => $payrolls,
            'filters' => [
                'month' => $month,
                'year' => $year,
                'status' => $status,
            ],
        ]);
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
        ]);

        $employees = Employee::query()->with('position')->where('status', 'active')->get();

        foreach ($employees as $employee) {
            Payroll::query()->firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'month' => $validated['month'],
                    'year' => $validated['year'],
                ],
                [
                    'position_id' => $employee->position_id,
                    'basic_salary' => $employee->salary,
                    'allowance' => $employee->allowance,
                    'insurance' => $employee->insurance,
                    'status' => 'draft',
                ]
            );
        }

        return redirect()->route('payrolls.index', [
            'month' => $validated['month'],
            'year' => $validated['year'],
        ])->with('success', 'Payroll periode berhasil digenerate.');
    }

    public function update(Request $request, Payroll $payroll)
    {
        $validated = $request->validate([
            'basic_salary' => 'required|integer|min:0',
            'allowance' => 'required|integer|min:0',
            'insurance' => 'required|integer|min:0',
            'status' => 'required|in:draft,paid',
        ]);

        $payroll->update($validated);

        return redirect()->back()->with('success', 'Payroll berhasil diperbarui.');
    }

    public function destroy(Payroll $payroll)
    {
        $payroll->delete();

        return redirect()->back()->with('success', 'Payroll berhasil dihapus.');
    }
}

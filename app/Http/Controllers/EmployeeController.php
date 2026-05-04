<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Position;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->get('search', ''));
        $status = (string) $request->get('status', '');

        $query = Employee::query()->with('position');

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhereHas('position', fn ($positionQuery) => $positionQuery->where('name', 'like', $like));
            });
        }

        if (in_array($status, ['active', 'inactive'])) {
            $query->where('status', $status);
        }

        return Inertia::render('Payroll/Employees', [
            'employees' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'positions' => Position::query()->orderBy('name')->get(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position_id' => 'required|exists:positions,id',
            'salary' => 'required|integer|min:0',
            'allowance' => 'required|integer|min:0',
            'insurance' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        Employee::query()->create($validated);

        return redirect()->route('employees.index')->with('success', 'Employee berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position_id' => 'required|exists:positions,id',
            'salary' => 'required|integer|min:0',
            'allowance' => 'required|integer|min:0',
            'insurance' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        $employee->update($validated);

        return redirect()->route('employees.index')->with('success', 'Employee berhasil diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        if ($employee->payrolls()->exists()) {
            return back()->withErrors([
                'employee' => 'Employee tidak dapat dihapus karena sudah memiliki data payroll.',
            ]);
        }

        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Employee berhasil dihapus.');
    }

    public function storePosition(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:positions,name',
            'description' => 'nullable|string',
        ]);

        Position::query()->create($validated);

        return redirect()->route('employees.index')->with('success', 'Position berhasil ditambahkan.');
    }

    public function updatePosition(Request $request, Position $position)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:positions,name,'.$position->id,
            'description' => 'nullable|string',
        ]);

        $position->update($validated);

        return redirect()->route('employees.index')->with('success', 'Position berhasil diperbarui.');
    }

    public function destroyPosition(Position $position)
    {
        if ($position->employees()->exists()) {
            return back()->withErrors([
                'position' => 'Position tidak dapat dihapus karena masih digunakan employee.',
            ]);
        }

        $position->delete();

        return redirect()->route('employees.index')->with('success', 'Position berhasil dihapus.');
    }
}

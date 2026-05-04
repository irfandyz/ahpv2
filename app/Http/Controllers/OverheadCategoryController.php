<?php

namespace App\Http\Controllers;

use App\Models\OverheadCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OverheadCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->get('search', ''));

        $query = OverheadCategory::query();

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->orderBy('name')->paginate(15)->withQueryString();

        return Inertia::render('Overheads/Categories', [
            'categories' => $categories,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:overhead_categories,name',
            'color' => 'required|string|max:20',
            'default_expense_type' => 'required|in:cogs,opex',
            'is_active' => 'boolean',
        ]);

        OverheadCategory::create([
            'name' => $validated['name'],
            'color' => $validated['color'],
            'default_expense_type' => $validated['default_expense_type'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('overhead-categories.index')->with('success', 'Category berhasil ditambahkan.');
    }

    public function update(Request $request, OverheadCategory $overheadCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:overhead_categories,name,'.$overheadCategory->id,
            'color' => 'required|string|max:20',
            'default_expense_type' => 'required|in:cogs,opex',
            'is_active' => 'boolean',
        ]);

        $overheadCategory->update([
            'name' => $validated['name'],
            'color' => $validated['color'],
            'default_expense_type' => $validated['default_expense_type'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('overhead-categories.index')->with('success', 'Category berhasil diperbarui.');
    }

    public function destroy(OverheadCategory $overheadCategory)
    {
        if ($overheadCategory->overheads()->exists()) {
            return back()->withErrors([
                'category' => 'Category tidak dapat dihapus karena masih digunakan oleh data overhead.',
            ]);
        }

        $overheadCategory->delete();

        return redirect()->route('overhead-categories.index')->with('success', 'Category berhasil dihapus.');
    }
}

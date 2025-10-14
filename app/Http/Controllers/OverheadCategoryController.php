<?php

namespace App\Http\Controllers;

use App\Models\OverheadCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OverheadCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = OverheadCategory::withCount('overheads')->withSum('overheads', 'amount');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('name')->paginate(15);

        return Inertia::render('MasterData/OverheadCategories/Index', [
            'categories' => $categories,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('MasterData/OverheadCategories/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:overhead_categories,name',
            'description' => 'nullable|string',
        ]);

        OverheadCategory::create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return redirect()->route('overhead-categories.index')
            ->with('success', 'Kategori overhead berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(OverheadCategory $overheadCategory)
    {
        $overheadCategory->load(['overheads' => function ($query) {
            $query->with('approver')->orderBy('date', 'desc');
        }]);

        return Inertia::render('MasterData/OverheadCategories/Show', [
            'category' => $overheadCategory,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(OverheadCategory $overheadCategory)
    {
        return Inertia::render('MasterData/OverheadCategories/Edit', [
            'category' => $overheadCategory,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, OverheadCategory $overheadCategory)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:overhead_categories,name,' . $overheadCategory->id,
            'description' => 'nullable|string',
        ]);

        $overheadCategory->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return redirect()->route('overhead-categories.index')
            ->with('success', 'Kategori overhead berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OverheadCategory $overheadCategory)
    {
        // Check if category has overheads
        if ($overheadCategory->overheads()->count() > 0) {
            return redirect()->route('overhead-categories.index')
                ->with('error', 'Tidak dapat menghapus kategori yang memiliki overhead.');
        }

        $overheadCategory->delete();

        return redirect()->route('overhead-categories.index')
            ->with('success', 'Kategori overhead berhasil dihapus.');
    }
}

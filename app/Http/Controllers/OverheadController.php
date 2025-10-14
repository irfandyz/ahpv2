<?php

namespace App\Http\Controllers;

use App\Models\Overhead;
use App\Models\OverheadCategory;
use App\Models\OverheadImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class OverheadController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Overhead::with(['category', 'approver', 'images']);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($categoryQuery) use ($search) {
                      $categoryQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // Filter by amount range
        if ($request->filled('amount_min')) {
            $query->where('amount', '>=', $request->amount_min);
        }

        if ($request->filled('amount_max')) {
            $query->where('amount', '<=', $request->amount_max);
        }

        $overheads = $query->orderBy('date', 'desc')->paginate(15);

        // Get analytics data
        $analytics = Overhead::getAnalyticsData();

        // Get categories for filter
        $categories = OverheadCategory::orderBy('name')->get();

        // Add business logic for edit/delete permissions
        $overheads->getCollection()->transform(function ($overhead) {
            $overhead->can_be_edited_by = $overhead->canBeEditedBy(auth()->id());
            $overhead->can_be_deleted_by = $overhead->canBeDeletedBy(auth()->id());
            return $overhead;
        });

        return Inertia::render('Finance/Overheads/Index', [
            'overheads' => $overheads,
            'analytics' => $analytics,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category_id', 'date_from', 'date_to', 'amount_min', 'amount_max']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = OverheadCategory::orderBy('name')->get();
        
        return Inertia::render('Finance/Overheads/Create', [
            'categories' => $categories,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'description' => 'nullable|string',
            'amount' => 'required|integer|min:0',
            'category_id' => 'required|exists:overhead_categories,id',
            'images' => 'nullable|array',
            'images.*' => 'file|mimes:jpg,jpeg,png,pdf,doc,docx|max:5120', // 5MB max
        ]);

        $overhead = Overhead::create([
            'name' => $request->name,
            'date' => $request->date,
            'description' => $request->description,
            'amount' => $request->amount,
            'category_id' => $request->category_id,
            'approved_by' => auth()->id(),
        ]);

        // Handle file uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = 'overhead_' . $overhead->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('overheads', $filename, 'public');
                
                OverheadImage::create([
                    'overhead_id' => $overhead->id,
                    'image' => $path,
                ]);
            }
        }

        return redirect()->route('overheads.index')
            ->with('success', 'Overhead berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Overhead $overhead)
    {
        $overhead->load(['category', 'approver', 'images']);
        
        // Add business logic for edit/delete permissions
        $overhead->can_be_edited_by = $overhead->canBeEditedBy(auth()->id());
        $overhead->can_be_deleted_by = $overhead->canBeDeletedBy(auth()->id());
        
        return Inertia::render('Finance/Overheads/Show', [
            'overhead' => $overhead,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Overhead $overhead)
    {
        // Check if user can edit this overhead
        if (!$overhead->canBeEditedBy(auth()->id())) {
            return redirect()->route('overheads.index')
                ->with('error', 'Anda tidak memiliki izin untuk mengedit overhead ini.');
        }

        $overhead->load(['category', 'approver', 'images']);
        $categories = OverheadCategory::orderBy('name')->get();
        
        return Inertia::render('Finance/Overheads/Edit', [
            'overhead' => $overhead,
            'categories' => $categories,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Overhead $overhead)
    {
        // Check if user can edit this overhead
        if (!$overhead->canBeEditedBy(auth()->id())) {
            return back()->withErrors(['permission' => 'Anda tidak memiliki izin untuk mengedit overhead ini.']);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'description' => 'nullable|string',
            'amount' => 'required|integer|min:0',
            'category_id' => 'required|exists:overhead_categories,id',
            'images' => 'nullable|array',
            'images.*' => 'file|mimes:jpg,jpeg,png,pdf,doc,docx|max:5120', // 5MB max
            'remove_images' => 'nullable|array',
            'remove_images.*' => 'integer|exists:overhead_images,id',
        ]);

        $overhead->update([
            'name' => $request->name,
            'date' => $request->date,
            'description' => $request->description,
            'amount' => $request->amount,
            'category_id' => $request->category_id,
        ]);

        // Handle image removal
        if ($request->filled('remove_images')) {
            foreach ($request->remove_images as $imageId) {
                $image = OverheadImage::find($imageId);
                if ($image && $image->overhead_id === $overhead->id) {
                    // Delete file from storage
                    if (Storage::disk('public')->exists($image->image)) {
                        Storage::disk('public')->delete($image->image);
                    }
                    $image->delete();
                }
            }
        }

        // Handle new file uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = 'overhead_' . $overhead->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('overheads', $filename, 'public');
                
                OverheadImage::create([
                    'overhead_id' => $overhead->id,
                    'image' => $path,
                ]);
            }
        }

        return redirect()->route('overheads.show', $overhead)
            ->with('success', 'Overhead berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Overhead $overhead)
    {
        // Check if user can delete this overhead
        if (!$overhead->canBeDeletedBy(auth()->id())) {
            return redirect()->route('overheads.index')
                ->with('error', 'Anda tidak memiliki izin untuk menghapus overhead ini.');
        }

        // Delete all associated images
        foreach ($overhead->images as $image) {
            if (Storage::disk('public')->exists($image->image)) {
                Storage::disk('public')->delete($image->image);
            }
        }

        $overhead->delete();

        return redirect()->route('overheads.index')
            ->with('success', 'Overhead berhasil dihapus.');
    }
}

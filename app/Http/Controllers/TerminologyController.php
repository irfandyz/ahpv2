<?php

namespace App\Http\Controllers;

use App\Models\Terminology;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
// use Illuminate\Support\Facades\Http; // removed (Ask AI)

class TerminologyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 15);
        
        $terminologies = Terminology::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Terminology/Index', [
            'terminologies' => $terminologies,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Terminology/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:terminologies,name',
            'description' => 'required|string|max:1000',
        ]);

        Terminology::create($validated);

        return redirect()->route('terminology.index')
            ->with('success', 'Terminology created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Terminology $terminology): Response
    {
        return Inertia::render('Terminology/Show', [
            'terminology' => $terminology,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Terminology $terminology): Response
    {
        return Inertia::render('Terminology/Edit', [
            'terminology' => $terminology,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Terminology $terminology)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:terminologies,name,' . $terminology->id,
            'description' => 'required|string|max:1000',
        ]);

        $terminology->update($validated);

        return redirect()->route('terminology.index')
            ->with('success', 'Terminology updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Terminology $terminology)
    {
        $terminology->delete();

        return redirect()->route('terminology.index')
            ->with('success', 'Terminology deleted successfully!');
    }

    /**
     * Search terminologies for dictionary functionality.
     */
    public function search(Request $request)
    {
        $search = $request->get('q', '');
        
        $terminologies = Terminology::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json($terminologies);
    }

    // Ask AI feature removed
}

<?php

namespace App\Http\Controllers;

use App\Models\PriceList;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PriceListController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = PriceList::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('origin', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%")
                  ->orWhere('unit_type', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $priceLists = $query->orderBy('origin')
            ->orderBy('destination')
            ->get();

        return Inertia::render('PriceList/Index', [
            'priceLists' => $priceLists,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'price_per_kg' => 'required|integer|min:0',
            'price_per_unit' => 'required|integer|min:0',
            'unit_type' => 'required|string|max:255',
            'min_weight_kg' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
        ]);

        PriceList::create($request->all());

        return redirect()->route('price-lists.index')
            ->with('success', 'Price list created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(PriceList $priceList): Response
    {
        return Inertia::render('PriceList/Show', [
            'priceList' => $priceList,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PriceList $priceList): Response
    {
        return Inertia::render('PriceList/Edit', [
            'priceList' => $priceList,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PriceList $priceList)
    {
        $request->validate([
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'price_per_kg' => 'required|integer|min:0',
            'price_per_unit' => 'required|integer|min:0',
            'unit_type' => 'required|string|max:255',
            'min_weight_kg' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
        ]);

        $priceList->update($request->all());

        return redirect()->route('price-lists.index')
            ->with('success', 'Price list updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PriceList $priceList)
    {
        $priceList->delete();

        return redirect()->route('price-lists.index')
            ->with('success', 'Price list deleted successfully.');
    }
}

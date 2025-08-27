<?php

namespace App\Http\Controllers;

use App\Models\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RouteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        
        $routes = Route::withCount(['expeditions' => function ($query) {
            $query->where('expedition_type', 'vendor');
        }])
            ->orderBy('moda')->orderBy('name')
            ->paginate($perPage);
        
        return Inertia::render('MasterData/Routes/Index', [
            'routes' => $routes
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('MasterData/Routes/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:routes|regex:/^[A-Z_]+$/',
            'moda' => 'required|string|in:LAND,SEA,AIR,IMPORT SEA,IMPORT AIR,EXPORT SEA,EXPORT AIR,WAREHOUSE / STORAGE',
            'name' => 'required|string|max:255|unique:routes',
            'description' => 'required|string|max:500',
            'ratio_cost' => 'nullable|numeric|min:0|max:999999',
        ], [
            'code.regex' => 'Code must contain only uppercase letters and underscores.',
            'moda.in' => 'Transportation mode must be one of the allowed values.',
            'ratio_cost.numeric' => 'Ratio cost must be a number.',
            'ratio_cost.min' => 'Ratio cost must be at least 0.',
            'ratio_cost.max' => 'Ratio cost cannot exceed 999,999.',
        ]);

        Route::create([
            'code' => $request->code,
            'moda' => $request->moda,
            'name' => $request->name,
            'description' => $request->description,
            'ratio_cost' => $request->ratio_cost,
        ]);

        return redirect()->route('routes.index')
            ->with('success', 'Route created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Route $route)
    {
        return Inertia::render('MasterData/Routes/Edit', [
            'route' => $route
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Route $route)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:routes,code,' . $route->id . '|regex:/^[A-Z_]+$/',
            'moda' => 'required|string|in:LAND,SEA,AIR,IMPORT SEA,IMPORT AIR,EXPORT SEA,EXPORT AIR,WAREHOUSE / STORAGE',
            'name' => 'required|string|max:255|unique:routes,name,' . $route->id,
            'description' => 'required|string|max:500',
            'ratio_cost' => 'nullable|numeric|min:0|max:999999',
        ], [
            'code.regex' => 'Code must contain only uppercase letters and underscores.',
            'moda.in' => 'Transportation mode must be one of the allowed values.',
            'ratio_cost.numeric' => 'Ratio cost must be a number.',
            'ratio_cost.min' => 'Ratio cost must be at least 0.',
            'ratio_cost.max' => 'Ratio cost cannot exceed 999,999.',
        ]);

        $route->update([
            'code' => $request->code,
            'moda' => $request->moda,
            'name' => $request->name,
            'description' => $request->description,
            'ratio_cost' => $request->ratio_cost,
        ]);

        return redirect()->route('routes.index')
            ->with('success', 'Route updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Route $route)
    {
        // Check if route is being used by expeditions
        if ($route->expeditions()->count() > 0) {
            return back()->with('error', 'Cannot delete route. It is being used by expeditions.');
        }

        $route->delete();

        return redirect()->route('routes.index')
            ->with('success', 'Route deleted successfully.');
    }
}

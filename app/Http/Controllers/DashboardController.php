<?php

namespace App\Http\Controllers;

use App\Models\Expedition;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\Fleet;
use App\Models\FleetType;
use App\Models\Driver;
use App\Models\Route;
use App\Models\IndustrySector;
use App\Models\ExpeditionCostFleet;
use App\Models\ExpeditionCostVendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the dashboard with real-time data.
     */
    public function index(Request $request): Response
    {
        try {
            // Always try to get real data from database first
            \Log::info('Dashboard: Fetching real data from database');
            
            // Get filter parameters with validation
            $showAllYear = $request->boolean('all_year', true);
            $selectedYear = $request->integer('year', now()->year);
            
            // Validate year range
            $currentYear = now()->year;
            if ($selectedYear < $currentYear - 10 || $selectedYear > $currentYear + 1) {
                $selectedYear = $currentYear;
            }
            
            \Log::info("Dashboard: Filter parameters", [
                'showAllYear' => $showAllYear,
                'selectedYear' => $selectedYear,
                'request_all_year' => $request->input('all_year'),
                'request_year' => $request->input('year')
            ]);
            
            // Determine data period based on filters
            if ($showAllYear) {
                // Use all-time data
                $dataMonth = null;
                $dataYear = null;
                \Log::info("Dashboard: Using all-time data");
            } else {
                // Use specific year data
                $dataMonth = null; // We'll use year-level aggregation
                $dataYear = $selectedYear;
                \Log::info("Dashboard: Using data for year {$dataYear}");
            }
            
            $kpis = $this->getKPIs($dataMonth, $dataYear, $showAllYear);
            $expeditionStatus = $this->getExpeditionStatus($dataYear, $showAllYear);
            $monthlyRevenue = $this->getMonthlyRevenue($dataYear, $showAllYear);
            $topRoutes = $this->getTopRoutes($dataMonth, $dataYear, $showAllYear);
            $costBreakdown = $this->getCostBreakdown($dataMonth, $dataYear, $showAllYear);
            $recentAlerts = $this->getRecentAlerts();
            $fleetUtilization = $this->getFleetUtilization($dataYear, $showAllYear);
            $customerAnalytics = $this->getCustomerAnalytics($dataMonth, $dataYear, $showAllYear);
            $vendorPerformance = $this->getVendorPerformance($dataMonth, $dataYear, $showAllYear);
            
            // Debug logging
            \Log::info('Dashboard: KPIs data', $kpis);
            \Log::info('Dashboard: Expedition Status data', $expeditionStatus);
            \Log::info('Dashboard: Monthly Revenue data', array_slice($monthlyRevenue, 0, 3)); // Log first 3 months
            
            \Log::info('Dashboard: Successfully fetched real data');
            
        } catch (\Exception $e) {
            // If there's an error, log it and return empty data (not dummy)
            \Log::error('Dashboard Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Return empty/zero data instead of dummy data
            $kpis = $this->getEmptyKPIs();
            $expeditionStatus = $this->getEmptyExpeditionStatus();
            $monthlyRevenue = $this->getEmptyMonthlyRevenue();
            $topRoutes = $this->getEmptyTopRoutes();
            $costBreakdown = $this->getEmptyCostBreakdown();
            $recentAlerts = $this->getEmptyRecentAlerts();
            $fleetUtilization = $this->getEmptyFleetUtilization();
            $customerAnalytics = $this->getEmptyCustomerAnalytics();
            $vendorPerformance = $this->getEmptyVendorPerformance();
        }

        // Final debug logging before sending to frontend
        \Log::info('Dashboard: Final data being sent to frontend', [
            'kpis_totalExpeditions' => $kpis['totalExpeditions'] ?? 'NOT_SET',
            'kpis_totalRevenue' => $kpis['totalRevenue'] ?? 'NOT_SET',
            'expeditionStatus_inProgress' => $expeditionStatus['in_progress'] ?? 'NOT_SET',
            'monthlyRevenue_count' => count($monthlyRevenue),
            'topRoutes_count' => count($topRoutes),
            'filters' => [
                'showAllYear' => $showAllYear,
                'selectedYear' => $selectedYear,
            ],
            'dataSummary' => $this->getDataSummary($showAllYear, $selectedYear),
        ]);

        return Inertia::render('Dashboard', [
            'kpis' => $kpis,
            'expeditionStatus' => $expeditionStatus,
            'monthlyRevenue' => $monthlyRevenue,
            'topRoutes' => $topRoutes,
            'costBreakdown' => $costBreakdown,
            'recentAlerts' => $recentAlerts,
            'fleetUtilization' => $fleetUtilization,
            'customerAnalytics' => $customerAnalytics,
            'vendorPerformance' => $vendorPerformance,
            'availableYears' => $this->getAvailableYears(),
            'currentFilters' => [
                'showAllYear' => $showAllYear,
                'selectedYear' => $selectedYear,
            ],
        ]);
    }

    /**
     * Get available years for filtering.
     */
    private function getAvailableYears(): array
    {
        // Get years from expeditions data
        // Use SQLite-compatible strftime; works on MySQL via function mapping when available
        $years = Expedition::selectRaw("CAST(strftime('%Y', created_at) AS INTEGER) as year")
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();
        
        // If no data, return current year and previous 5 years
        if (empty($years)) {
            $currentYear = now()->year;
            return range($currentYear, $currentYear - 5);
        }
        
        // Add current year if not in the list
        $currentYear = now()->year;
        if (!in_array($currentYear, $years)) {
            array_unshift($years, $currentYear);
        }
        
        // Limit to 6 years maximum
        return array_slice($years, 0, 6);
    }

    /**
     * Get data summary for debugging and monitoring.
     */
    private function getDataSummary(bool $showAllYear, int $selectedYear): array
    {
        $query = Expedition::query();
        
        if (!$showAllYear) {
            $query->whereYear('created_at', $selectedYear);
        }
        
        $totalExpeditions = $query->count();
        $completedExpeditions = (clone $query)->where('status', 'completed')->count();
        $revenue = $this->getRevenue($showAllYear ? null : $selectedYear, $showAllYear);
        $cost = $this->getCost($showAllYear ? null : $selectedYear, $showAllYear);
        
        return [
            'totalExpeditions' => $totalExpeditions,
            'completedExpeditions' => $completedExpeditions,
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $revenue - $cost,
            'period' => $showAllYear ? 'All Time' : "Year {$selectedYear}",
        ];
    }

    /**
     * Get key performance indicators.
     */
    private function getKPIs(?int $month, ?int $year, bool $showAllYear = true): array
    {
        \Log::info("Dashboard: getKPIs called with month {$month}, year {$year}, showAllYear: {$showAllYear}");
        
        // Get total expeditions based on filter
        $expeditionQuery = Expedition::query();
        if (!$showAllYear && $year) {
            $expeditionQuery->whereYear('created_at', $year);
            \Log::info("Dashboard: Applied year filter: {$year}");
        } else {
            \Log::info("Dashboard: Using all-time data for expeditions");
        }
        
        $totalExpeditions = $expeditionQuery->count();
        \Log::info("Dashboard: Total expeditions: {$totalExpeditions}");
        
        if ($totalExpeditions == 0) {
            \Log::info("Dashboard: No expeditions found, returning empty KPIs");
            return $this->getEmptyKPIs();
        }
        
        // Calculate revenue and costs based on filter
        \Log::info("Dashboard: Fetching revenue and costs...");
        $totalRevenue = $this->getRevenue($year, $showAllYear);
        $totalCost = $this->getCost($year, $showAllYear);
        
        \Log::info("Dashboard: Calculated totals", [
            'totalRevenue' => $totalRevenue,
            'totalCost' => $totalCost
        ]);
        
        $profitMargin = $totalRevenue > 0 ? (($totalRevenue - $totalCost) / $totalRevenue) * 100 : 0;
        \Log::info("Dashboard: Profit margin calculated: {$profitMargin}%");
        
        // Calculate on-time delivery rate
        \Log::info("Dashboard: Calculating on-time delivery rate...");
        $onTimeQuery = Expedition::where('eta', '>=', DB::raw('DATE(created_at)'));
        if (!$showAllYear && $year) {
            $onTimeQuery->whereYear('created_at', $year);
        }
        $onTimeDeliveries = $onTimeQuery->count();
        $onTimeDelivery = $totalExpeditions > 0 ? ($onTimeDeliveries / $totalExpeditions) * 100 : 0;
        \Log::info("Dashboard: On-time delivery calculated", [
            'onTimeDeliveries' => $onTimeDeliveries,
            'totalExpeditions' => $totalExpeditions,
            'percentage' => $onTimeDelivery
        ]);
        
        // Calculate fleet utilization
        \Log::info("Dashboard: Calculating fleet utilization...");
        $activeFleetsQuery = Fleet::whereHas('expeditions', function($query) use ($year, $showAllYear) {
            if (!$showAllYear && $year) {
                $query->whereYear('expeditions.created_at', $year);
            }
        });
        $activeFleets = $activeFleetsQuery->count();
        $totalFleets = Fleet::count();
        $fleetUtilization = $totalFleets > 0 ? ($activeFleets / $totalFleets) * 100 : 0;
        \Log::info("Dashboard: Fleet utilization calculated", [
            'activeFleets' => $activeFleets,
            'totalFleets' => $totalFleets,
            'utilization' => $fleetUtilization
        ]);

        // Calculate total cancelled charges
        $cancelledQuery = Expedition::where('status', 'cancelled')
            ->join('expedition_charges', 'expeditions.id', '=', 'expedition_charges.expedition_id');
        if (!$showAllYear && $year) {
            $cancelledQuery->whereYear('expeditions.created_at', $year);
        }
        $totalCancelledCharge = $cancelledQuery->sum(DB::raw('CAST(expedition_charges.amount AS UNSIGNED)'));
        
        // Calculate completed expeditions
        $completedQuery = Expedition::where('status', 'completed');
        if (!$showAllYear && $year) {
            $completedQuery->whereYear('created_at', $year);
        }
        $completedExpeditions = $completedQuery->count();

        $result = [
            'totalExpeditions' => $totalExpeditions,
            'totalCancelledCharge' => $totalCancelledCharge,
            'totalRevenue' => $totalRevenue,
            'totalCost' => $totalCost,
            'profitMargin' => round($profitMargin, 1),
            'completedExpeditions' => $completedExpeditions,
            'onTimeDelivery' => round($onTimeDelivery, 1),
            'fleetUtilization' => round($fleetUtilization, 1),
        ];
        
        \Log::info("Dashboard: Final KPIs result:", $result);
        
        return $result;
    }

    /**
     * Get revenue (both fleet and vendor) - completed expeditions only.
     */
    private function getRevenue(?int $year, bool $showAllYear = true): int
    {
        \Log::info("Dashboard: getRevenue called", [
            'year' => $year,
            'showAllYear' => $showAllYear
        ]);
        
        // Fleet expeditions revenue (completed only)
        $fleetQuery = Expedition::select('expeditions.id')
            ->where('expedition_type', 'fleet')
            ->where('status', 'completed')
            ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id');
        
        if (!$showAllYear && $year) {
            $fleetQuery->whereYear('expeditions.created_at', $year);
            \Log::info("Dashboard: Applied year filter to fleet revenue: {$year}");
        }
        
        $fleetRevenue = $fleetQuery->sum('expedition_cost_fleets.sales_amount');
        
        // Vendor expeditions revenue (completed only)
        $vendorQuery = Expedition::select('expeditions.id')
            ->where('expedition_type', 'vendor')
            ->where('status', 'completed')
            ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id');
        
        if (!$showAllYear && $year) {
            $vendorQuery->whereYear('expeditions.created_at', $year);
            \Log::info("Dashboard: Applied year filter to vendor revenue: {$year}");
        }
        
        $vendorRevenue = $vendorQuery->sum('expedition_cost_vendors.sales_amount');
        
        $totalRevenue = $fleetRevenue + $vendorRevenue;
        
        \Log::info("Dashboard: Revenue calculated", [
            'fleetRevenue' => $fleetRevenue,
            'vendorRevenue' => $vendorRevenue,
            'totalRevenue' => $totalRevenue
        ]);
        
        return $totalRevenue;
    }

    /**
     * Get cost (both fleet and vendor) - completed expeditions only.
     */
    private function getCost(?int $year, bool $showAllYear = true): int
    {
        // Fleet expeditions cost (completed only)
        $fleetQuery = Expedition::select('expeditions.id')
            ->where('expedition_type', 'fleet')
            ->where('status', 'completed')
            ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id');
        
        if (!$showAllYear && $year) {
            $fleetQuery->whereYear('expeditions.created_at', $year);
        }
        
        $fleetCost = $fleetQuery->sum('expedition_cost_fleets.total_cost');
        
        // Vendor expeditions cost (completed only)
        $vendorQuery = Expedition::select('expeditions.id')
            ->where('expedition_type', 'vendor')
            ->where('status', 'completed')
            ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id');
        
        if (!$showAllYear && $year) {
            $vendorQuery->whereYear('expeditions.created_at', $year);
        }
        
        $vendorCost = $vendorQuery->sum('expedition_cost_vendors.total_cost');
        
        return $fleetCost + $vendorCost;
    }

    /**
     * Get expedition status counts.
     */
    private function getExpeditionStatus(?int $year, bool $showAllYear = true): array
    {
        \Log::info("Dashboard: getExpeditionStatus called", [
            'year' => $year,
            'showAllYear' => $showAllYear
        ]);
        
        $baseQuery = Expedition::query();
        if (!$showAllYear && $year) {
            $baseQuery->whereYear('created_at', $year);
            \Log::info("Dashboard: Applied year filter to expedition status: {$year}");
        }

        $pending = (clone $baseQuery)->where('status', 'pending')->count();
        $inProgress = (clone $baseQuery)->where('status', 'in_progress')->count();
        $completed = (clone $baseQuery)->where('status', 'completed')->count();
        $cancelled = (clone $baseQuery)->where('status', 'cancelled')->count();
        $onHold = (clone $baseQuery)->where('status', 'on_hold')->count();

        return [
            'pending' => $pending,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'cancelled' => $cancelled,
            'on_hold' => $onHold,
        ];
    }

    /**
     * Get monthly revenue data for the year (both fleet and vendor).
     */
    private function getMonthlyRevenue(?int $year, bool $showAllYear = true): array
    {
        \Log::info("Dashboard: getMonthlyRevenue called", [
            'year' => $year,
            'showAllYear' => $showAllYear
        ]);
        
        $months = [];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                      'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        if ($showAllYear) {
            \Log::info("Dashboard: Processing all year data for monthly revenue");
            // For all year, show data for the last 12 months
            $startDate = Carbon::now()->subMonths(11)->startOfMonth();
            
            for ($i = 0; $i < 12; $i++) {
                $currentMonth = $startDate->copy()->addMonths($i);
                $monthName = $currentMonth->format('M');
                
                // Fleet expeditions revenue (completed only)
                $fleetRevenue = Expedition::select('expeditions.id')
                    ->whereMonth('expeditions.created_at', $currentMonth->month)
                    ->whereYear('expeditions.created_at', $currentMonth->year)
                    ->where('expedition_type', 'fleet')
                    ->where('status', 'completed')
                    ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                    ->sum('expedition_cost_fleets.sales_amount');
                
                // Vendor expeditions revenue (completed only)
                $vendorRevenue = Expedition::select('expeditions.id')
                    ->whereMonth('expeditions.created_at', $currentMonth->month)
                    ->whereYear('expeditions.created_at', $currentMonth->year)
                    ->where('expedition_type', 'vendor')
                    ->where('status', 'completed')
                    ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                    ->sum('expedition_cost_vendors.sales_amount');
                
                $totalRevenue = $fleetRevenue + $vendorRevenue;
                
                // Fleet expeditions cost (completed only)
                $fleetCost = Expedition::select('expeditions.id')
                    ->whereMonth('expeditions.created_at', $currentMonth->month)
                    ->whereYear('expeditions.created_at', $currentMonth->year)
                    ->where('expedition_type', 'fleet')
                    ->where('status', 'completed')
                    ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                    ->sum('expedition_cost_fleets.total_cost');
                
                // Vendor expeditions cost (completed only)
                $vendorCost = Expedition::select('expeditions.id')
                    ->whereMonth('expeditions.created_at', $currentMonth->month)
                    ->whereYear('expeditions.created_at', $currentMonth->year)
                    ->where('expedition_type', 'vendor')
                    ->where('status', 'completed')
                    ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                    ->sum('expedition_cost_vendors.total_cost');
                
                $totalCost = $fleetCost + $vendorCost;
                
                $months[] = [
                    'month' => $monthName,
                    'revenue' => $totalRevenue,
                    'cost' => $totalCost,
                ];
            }
            
            return $months;
        }
        
        // Check if there are any expeditions for this year
        $hasDataForYear = Expedition::whereYear('created_at', $year)->exists();
        
        \Log::info("Dashboard: Processing year-specific data", [
            'year' => $year,
            'hasDataForYear' => $hasDataForYear
        ]);
        
        if (!$hasDataForYear) {
            \Log::info("Dashboard: No data for year {$year}, returning empty monthly data");
            // Return empty data for all months
            for ($month = 1; $month <= 12; $month++) {
                $months[] = [
                    'month' => $monthNames[$month - 1],
                    'revenue' => 0,
                    'cost' => 0,
                ];
            }
            return $months;
        }
        
        for ($month = 1; $month <= 12; $month++) {
            // Fleet expeditions revenue (completed only)
            $fleetRevenue = Expedition::select('expeditions.id')
                ->whereMonth('expeditions.created_at', $month)
                ->whereYear('expeditions.created_at', $year)
                ->where('expedition_type', 'fleet')
                ->where('status', 'completed')
                ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                ->sum('expedition_cost_fleets.sales_amount');
            
            // Vendor expeditions revenue (completed only)
            $vendorRevenue = Expedition::select('expeditions.id')
                ->whereMonth('expeditions.created_at', $month)
                ->whereYear('expeditions.created_at', $year)
                ->where('expedition_type', 'vendor')
                ->where('status', 'completed')
                ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                ->sum('expedition_cost_vendors.sales_amount');
            
            $totalRevenue = $fleetRevenue + $vendorRevenue;
            
            // Fleet expeditions cost (completed only)
            $fleetCost = Expedition::select('expeditions.id')
                ->whereMonth('expeditions.created_at', $month)
                ->whereYear('expeditions.created_at', $year)
                ->where('expedition_type', 'fleet')
                ->where('status', 'completed')
                ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                ->sum('expedition_cost_fleets.total_cost');
            
            // Vendor expeditions cost (completed only)
            $vendorCost = Expedition::select('expeditions.id')
                ->whereMonth('expeditions.created_at', $month)
                ->whereYear('expeditions.created_at', $year)
                ->where('expedition_type', 'vendor')
                ->where('status', 'completed')
                ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                ->sum('expedition_cost_vendors.total_cost');
            
            $totalCost = $fleetCost + $vendorCost;
            
            $months[] = [
                'month' => $monthNames[$month - 1],
                'revenue' => $totalRevenue,
                'cost' => $totalCost,
            ];
        }
        
        return $months;
    }

    /**
     * Get top performing routes (both fleet and vendor).
     */
    private function getTopRoutes(?int $month, ?int $year, bool $showAllYear = true): array
    {
        // Get all routes with their performance data (completed expeditions only)
        $routes = Route::select('routes.id', 'routes.name')
            ->selectRaw('COUNT(expeditions.id) as total_expeditions')
            ->selectRaw('SUM(CASE WHEN expedition_cost_fleets.sales_amount IS NOT NULL THEN expedition_cost_fleets.sales_amount ELSE 0 END) as fleet_revenue')
            ->selectRaw('SUM(CASE WHEN expedition_cost_vendors.sales_amount IS NOT NULL THEN expedition_cost_vendors.sales_amount ELSE 0 END) as vendor_revenue')
            ->selectRaw('SUM(CASE WHEN expedition_cost_fleets.total_cost IS NOT NULL THEN expedition_cost_fleets.total_cost ELSE 0 END) as fleet_cost')
            ->selectRaw('SUM(CASE WHEN expedition_cost_vendors.total_cost IS NOT NULL THEN expedition_cost_vendors.total_cost ELSE 0 END) as vendor_cost')
            ->leftJoin('expeditions', 'routes.id', '=', 'expeditions.route_id')
            ->leftJoin('expedition_cost_fleets', function($join) use ($month, $year, $showAllYear) {
                $join->on('expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'fleet')
                     ->where('expeditions.status', '=', 'completed');
                
                if (!$showAllYear && $year) {
                    $join->whereYear('expeditions.created_at', $year);
                }
                if ($month) {
                    $join->whereMonth('expeditions.created_at', $month);
                }
            })
            ->leftJoin('expedition_cost_vendors', function($join) use ($month, $year, $showAllYear) {
                $join->on('expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'vendor')
                     ->where('expeditions.status', '=', 'completed');
                
                if (!$showAllYear && $year) {
                    $join->whereYear('expeditions.created_at', $year);
                }
                if ($month) {
                    $join->whereMonth('expeditions.created_at', $month);
                }
            });
        
        // Apply year filter to main query
        if (!$showAllYear && $year) {
            $routes->whereYear('expeditions.created_at', $year);
        }
        if ($month) {
            $routes->whereMonth('expeditions.created_at', $month);
        }
        
        $routes = $routes->where('expeditions.status', 'completed')
            ->groupBy('routes.id', 'routes.name')
            ->having('total_expeditions', '>', 0)
            ->get()
            ->map(function($route) {
                $totalRevenue = $route->fleet_revenue + $route->vendor_revenue;
                $totalCost = $route->fleet_cost + $route->vendor_cost;
                $profit = $totalRevenue - $totalCost;
                
                return [
                    'route_name' => $route->name,
                    'volume' => $route->total_expeditions,
                    'revenue' => $totalRevenue,
                    'profit' => $profit,
                ];
            })
            ->sortByDesc('revenue')
            ->take(5)
            ->values()
            ->toArray();
        
        return $routes;
    }

    /**
     * Get cost breakdown by category (both fleet and vendor).
     */
    private function getCostBreakdown(?int $month, ?int $year, bool $showAllYear = true): array
    {
        $breakdown = [];
        
        // Fleet costs
        $fleetQuery = ExpeditionCostFleet::select('expedition_cost_fleets.total_cost')
            ->join('expeditions', 'expedition_cost_fleets.expedition_id', '=', 'expeditions.id')
            ->where('expeditions.expedition_type', 'fleet');
        
        if (!$showAllYear && $year) {
            $fleetQuery->whereYear('expeditions.created_at', $year);
        }
        if ($month) {
            $fleetQuery->whereMonth('expeditions.created_at', $month);
        }
        
        $fleetTotalCost = $fleetQuery->sum('expedition_cost_fleets.total_cost');
        
        // Vendor costs
        $vendorQuery = ExpeditionCostVendor::select('expedition_cost_vendors.total_cost')
            ->join('expeditions', 'expedition_cost_vendors.expedition_id', '=', 'expeditions.id')
            ->where('expeditions.expedition_type', 'vendor');
        
        if (!$showAllYear && $year) {
            $vendorQuery->whereYear('expeditions.created_at', $year);
        }
        if ($month) {
            $vendorQuery->whereMonth('expeditions.created_at', $month);
        }
        
        $vendorTotalCost = $vendorQuery->sum('expedition_cost_vendors.total_cost');
        
        $totalCost = $fleetTotalCost + $vendorTotalCost;
        
        if ($totalCost == 0) {
            return [];
        }
        
        // Fleet cost categories
        if ($fleetTotalCost > 0) {
            $fleetCategories = [
                'Transportation' => 'transportation_cost',
                'Fuel' => 'fuel_cost',
                'Toll & Port' => DB::raw('COALESCE(tolling_cost, 0) + COALESCE(port_cost, 0)'),
                'Driver Cost' => 'driver_cost',
                'Insurance' => 'insurance_cost',
                'Other' => 'other_cost',
            ];
            
            foreach ($fleetCategories as $name => $field) {
                $amountQuery = ExpeditionCostFleet::select('expedition_cost_fleets.id')
                    ->join('expeditions', 'expedition_cost_fleets.expedition_id', '=', 'expeditions.id')
                    ->where('expeditions.expedition_type', 'fleet');
                
                if (!$showAllYear && $year) {
                    $amountQuery->whereYear('expeditions.created_at', $year);
                }
                if ($month) {
                    $amountQuery->whereMonth('expeditions.created_at', $month);
                }
                
                $amount = $amountQuery->sum($field);
                
                if ($amount > 0) {
                    $percentage = ($amount / $totalCost) * 100;
                    $breakdown[] = [
                        'category' => $name,
                        'percentage' => round($percentage, 1),
                        'amount' => $amount,
                    ];
                }
            }
        }
        
        // Vendor cost categories
        if ($vendorTotalCost > 0) {
            $vendorCategories = [
                'Vendor Cost' => 'vendor_cost',
                'Deposit' => 'deposit_cost',
                'Other' => 'other_cost',
            ];
            
            foreach ($vendorCategories as $name => $field) {
                $amountQuery = ExpeditionCostVendor::select('expedition_cost_vendors.id')
                    ->join('expeditions', 'expedition_cost_vendors.expedition_id', '=', 'expeditions.id')
                    ->where('expeditions.expedition_type', 'vendor');
                
                if (!$showAllYear && $year) {
                    $amountQuery->whereYear('expeditions.created_at', $year);
                }
                if ($month) {
                    $amountQuery->whereMonth('expeditions.created_at', $month);
                }
                
                $amount = $amountQuery->sum($field);
                
                if ($amount > 0) {
                    $percentage = ($amount / $totalCost) * 100;
                    $breakdown[] = [
                        'category' => $name,
                        'percentage' => round($percentage, 1),
                        'amount' => $amount,
                    ];
                }
            }
        }
        
        // Sort by percentage descending
        usort($breakdown, function($a, $b) {
            return $b['percentage'] <=> $a['percentage'];
        });
        
        return $breakdown;
    }

    /**
     * Get recent alerts and notifications.
     */
    private function getRecentAlerts(): array
    {
        $alerts = [];
        
        // ETA approaching alerts
        $etaAlerts = Expedition::where('eta', '>', Carbon::now())
            ->where('eta', '<=', Carbon::now()->addHours(24))
            ->limit(3)
            ->get();
            
        foreach ($etaAlerts as $expedition) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "ETA approaching for Expedition #{$expedition->order_number}",
                'time' => Carbon::parse($expedition->eta)->diffForHumans(),
            ];
        }
        
        // Cost overrun alerts (fleet)
        $fleetCostAlerts = ExpeditionCostFleet::where('total_cost', '>', DB::raw('sales_amount * 0.8'))
            ->whereHas('expedition', function($query) {
                $query->where('created_at', '>=', Carbon::now()->subDays(7));
            })
            ->limit(2)
            ->get();
            
        foreach ($fleetCostAlerts as $cost) {
            $alerts[] = [
                'type' => 'error',
                'message' => "Cost overrun detected for Fleet Expedition #{$cost->expedition->order_number}",
                'time' => Carbon::parse($cost->created_at)->diffForHumans(),
            ];
        }
        
        // Cost overrun alerts (vendor)
        $vendorCostAlerts = ExpeditionCostVendor::where('total_cost', '>', DB::raw('sales_amount * 0.8'))
            ->whereHas('expedition', function($query) {
                $query->where('created_at', '>=', Carbon::now()->subDays(7));
            })
            ->limit(2)
            ->get();
            
        foreach ($vendorCostAlerts as $cost) {
            $alerts[] = [
                'type' => 'error',
                'message' => "Cost overrun detected for Vendor Expedition #{$cost->expedition->order_number}",
                'time' => Carbon::parse($cost->created_at)->diffForHumans(),
            ];
        }
        
        // Recent completions
        $recentCompletions = Expedition::where('eta', '<=', Carbon::now())
            ->where('created_at', '>=', Carbon::now()->subDays(1))
            ->limit(2)
            ->get();
            
        foreach ($recentCompletions as $expedition) {
            $alerts[] = [
                'type' => 'success',
                'message' => "Expedition #{$expedition->order_number} completed successfully",
                'time' => Carbon::parse($expedition->eta)->diffForHumans(),
            ];
        }
        
        // Sort by time (most recent first)
        usort($alerts, function($a, $b) {
            return strtotime($b['time']) - strtotime($a['time']);
        });
        
        return array_slice($alerts, 0, 5);
    }

    /**
     * Get empty KPIs when no data available.
     */
    private function getEmptyKPIs(): array
    {
        return [
            'totalExpeditions' => 0,
            'totalCancelledCharge' => 0,
            'totalRevenue' => 0,
            'totalCost' => 0,
            'profitMargin' => 0,
            'completedExpeditions' => 0,
            'onTimeDelivery' => 0,
            'fleetUtilization' => 0,
        ];
    }

    /**
     * Get empty expedition status when no data available.
     */
    private function getEmptyExpeditionStatus(): array
    {
        return [
            'pending' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'on_hold' => 0,
        ];
    }

    /**
     * Get empty monthly revenue when no data available.
     */
    private function getEmptyMonthlyRevenue(): array
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                  'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        $data = [];
        foreach ($months as $month) {
            $data[] = [
                'month' => $month,
                'revenue' => 0,
                'cost' => 0,
            ];
        }
        
        return $data;
    }

    /**
     * Get empty top routes when no data available.
     */
    private function getEmptyTopRoutes(): array
    {
        return [];
    }

    /**
     * Get empty cost breakdown when no data available.
     */
    private function getEmptyCostBreakdown(): array
    {
        return [];
    }

    /**
     * Get empty recent alerts when no data available.
     */
    private function getEmptyRecentAlerts(): array
    {
        return [];
    }

    /**
     * Get empty fleet utilization when no data available.
     */
    private function getEmptyFleetUtilization(): array
    {
        return [
            'total' => 0,
            'active' => 0,
            'utilization' => 0,
            'byType' => [],
        ];
    }

    /**
     * Get empty customer analytics when no data available.
     */
    private function getEmptyCustomerAnalytics(): array
    {
        return [
            'topCustomers' => [],
            'totalCustomers' => 0,
            'activeCustomers' => 0,
        ];
    }

    /**
     * Get empty vendor performance when no data available.
     */
    private function getEmptyVendorPerformance(): array
    {
        return [
            'vendorStats' => [],
            'totalVendors' => 0,
            'activeVendors' => 0,
        ];
    }



    /**
     * Get fleet utilization data.
     */
    private function getFleetUtilization(?int $year, bool $showAllYear = true): array
    {
        $totalFleets = Fleet::count();
        
        $activeFleetsQuery = Fleet::whereHas('expeditions', function($query) use ($year, $showAllYear) {
            if (!$showAllYear && $year) {
                $query->whereYear('expeditions.created_at', $year);
            } else {
                $query->where('expeditions.created_at', '>=', Carbon::now()->subDays(30));
            }
        });
        
        $activeFleets = $activeFleetsQuery->count();
        
        $fleetTypesQuery = FleetType::withCount(['fleets' => function($query) use ($year, $showAllYear) {
            $query->whereHas('expeditions', function($subQuery) use ($year, $showAllYear) {
                if (!$showAllYear && $year) {
                    $subQuery->whereYear('expeditions.created_at', $year);
                } else {
                    $subQuery->where('expeditions.created_at', '>=', Carbon::now()->subDays(30));
                }
            });
        }]);
        
        $fleetTypes = $fleetTypesQuery->get();
        
        return [
            'total' => $totalFleets,
            'active' => $activeFleets,
            'utilization' => $totalFleets > 0 ? ($activeFleets / $totalFleets) * 100 : 0,
            'byType' => $fleetTypes,
        ];
    }

    /**
     * Get customer analytics (both fleet and vendor expeditions).
     */
    private function getCustomerAnalytics(?int $month, ?int $year, bool $showAllYear = true): array
    {
        // Get all customers with their expedition data
        $customers = Customer::select('customers.id', 'customers.name')
            ->selectRaw('COUNT(expeditions.id) as total_expeditions')
            ->selectRaw('SUM(CASE WHEN expedition_cost_fleets.sales_amount IS NOT NULL THEN expedition_cost_fleets.sales_amount ELSE 0 END) as fleet_revenue')
            ->selectRaw('SUM(CASE WHEN expedition_cost_vendors.sales_amount IS NOT NULL THEN expedition_cost_vendors.sales_amount ELSE 0 END) as vendor_revenue')
            ->leftJoin('expeditions', 'customers.id', '=', 'expeditions.customer_id')
            ->leftJoin('expedition_cost_fleets', function($join) use ($month, $year, $showAllYear) {
                $join->on('expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'fleet');
                
                if (!$showAllYear && $year) {
                    $join->whereYear('expeditions.created_at', $year);
                }
                if ($month) {
                    $join->whereMonth('expeditions.created_at', $month);
                }
            })
            ->leftJoin('expedition_cost_vendors', function($join) use ($month, $year, $showAllYear) {
                $join->on('expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'vendor');
                
                if (!$showAllYear && $year) {
                    $join->whereYear('expeditions.created_at', $year);
                }
                if ($month) {
                    $join->whereMonth('expeditions.created_at', $month);
                }
            });
        
        // Apply year filter to main query
        if (!$showAllYear && $year) {
            $customers->whereYear('expeditions.created_at', $year);
        }
        if ($month) {
            $customers->whereMonth('expeditions.created_at', $month);
        }
        
        $customers = $customers->groupBy('customers.id', 'customers.name')
            ->having('total_expeditions', '>', 0)
            ->get()
            ->map(function($customer) {
                $totalRevenue = $customer->fleet_revenue + $customer->vendor_revenue;
                
                return [
                    'name' => $customer->name,
                    'expedition_count' => $customer->total_expeditions,
                    'total_revenue' => $totalRevenue,
                ];
            })
            ->sortByDesc('total_revenue')
            ->take(5)
            ->values()
            ->toArray();
            
        // Get active customers count
        $activeCustomersQuery = Customer::whereHas('expeditions', function($query) use ($month, $year, $showAllYear) {
            if (!$showAllYear && $year) {
                $query->whereYear('expeditions.created_at', $year);
            }
            if ($month) {
                $query->whereMonth('expeditions.created_at', $month);
            }
        });
        
        return [
            'topCustomers' => $customers,
            'totalCustomers' => Customer::count(),
            'activeCustomers' => $activeCustomersQuery->count(),
        ];
    }

    /**
     * Get vendor performance data.
     */
    private function getVendorPerformance(?int $month, ?int $year, bool $showAllYear = true): array
    {
        $vendorStatsQuery = Vendor::select('vendors.company')
            ->selectRaw('COUNT(expeditions.id) as expedition_count')
            ->selectRaw('AVG(expedition_cost_vendors.vendor_cost) as avg_cost')
            ->join('expeditions', 'vendors.id', '=', 'expeditions.vendor_id')
            ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id');
        
        if (!$showAllYear && $year) {
            $vendorStatsQuery->whereYear('expeditions.created_at', $year);
        }
        if ($month) {
            $vendorStatsQuery->whereMonth('expeditions.created_at', $month);
        }
        
        $vendorStats = $vendorStatsQuery->groupBy('vendors.id', 'vendors.company')
            ->orderByDesc('expedition_count')
            ->limit(5)
            ->get();
        
        // Get active vendors count
        $activeVendorsQuery = Vendor::whereHas('expeditions', function($query) use ($month, $year, $showAllYear) {
            if (!$showAllYear && $year) {
                $query->whereYear('expeditions.created_at', $year);
            }
            if ($month) {
                $query->whereMonth('expeditions.created_at', $month);
            }
        });
            
        return [
            'vendorStats' => $vendorStats,
            'totalVendors' => Vendor::count(),
            'activeVendors' => $activeVendorsQuery->count(),
        ];
    }

    /**
     * Test method to verify year filtering is working
     */
    public function testYearFilter(Request $request)
    {
        $year = $request->integer('year', 2024);
        $showAllYear = $request->boolean('all_year', false);
        
        // Test expedition counts
        $allTimeCount = Expedition::count();
        $yearCount = Expedition::whereYear('created_at', $year)->count();
        
        // Test revenue
        $allTimeRevenue = $this->getRevenue(null, true);
        $yearRevenue = $this->getRevenue($year, false);
        
        return response()->json([
            'year' => $year,
            'showAllYear' => $showAllYear,
            'allTimeExpeditions' => $allTimeCount,
            'yearExpeditions' => $yearCount,
            'allTimeRevenue' => $allTimeRevenue,
            'yearRevenue' => $yearRevenue,
            'expeditions_in_year' => Expedition::whereYear('created_at', $year)->get(['id', 'created_at', 'status'])->toArray()
        ]);
    }
}

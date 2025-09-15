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
    public function index(): Response
    {
        try {
            // Always try to get real data from database first
            \Log::info('Dashboard: Fetching real data from database');
            
            // Auto-detect the month and year where we have data
            $dataInfo = $this->getAvailableDataPeriod();
            $dataMonth = $dataInfo['month'];
            $dataYear = $dataInfo['year'];
            
            \Log::info("Dashboard: Using data from month {$dataMonth}, year {$dataYear}");
            
            $kpis = $this->getKPIs($dataMonth, $dataYear);
            $expeditionStatus = $this->getExpeditionStatus();
            $monthlyRevenue = $this->getMonthlyRevenue($dataYear);
            $topRoutes = $this->getTopRoutes($dataMonth, $dataYear);
            $costBreakdown = $this->getCostBreakdown($dataMonth, $dataYear);
            $recentAlerts = $this->getRecentAlerts();
            $fleetUtilization = $this->getFleetUtilization();
            $customerAnalytics = $this->getCustomerAnalytics($dataMonth, $dataYear);
            $vendorPerformance = $this->getVendorPerformance($dataMonth, $dataYear);
            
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
            'expeditionStatus_inProgress' => $expeditionStatus['inProgress'] ?? 'NOT_SET',
            'monthlyRevenue_count' => count($monthlyRevenue),
            'topRoutes_count' => count($topRoutes),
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
        ]);
    }

    /**
     * Auto-detect the month and year where we have expedition data.
     */
    private function getAvailableDataPeriod(): array
    {
        // Get the most recent expedition to determine available data period
        $latestExpedition = Expedition::orderBy('created_at', 'desc')->first();
        
        if ($latestExpedition) {
            $month = (int) $latestExpedition->created_at->format('n'); // 1-12
            $year = (int) $latestExpedition->created_at->format('Y');
            
            \Log::info("Dashboard: Detected data available for month {$month}, year {$year}");
            
            return [
                'month' => $month,
                'year' => $year
            ];
        }
        
        // Fallback to current month/year if no expeditions exist
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;
        
        \Log::info("Dashboard: No expeditions found, using current month {$currentMonth}, year {$currentYear}");
        
        return [
            'month' => $currentMonth,
            'year' => $currentYear
        ];
    }

    /**
     * Get key performance indicators.
     */
    private function getKPIs(int $month, int $year): array
    {
        \Log::info("Dashboard: getKPIs called with month {$month}, year {$year}");
        
        // Get total expeditions for all time first to check if there's any data
        $totalExpeditionsAllTime = Expedition::count();
        \Log::info("Dashboard: Total expeditions all time: {$totalExpeditionsAllTime}");
        
        if ($totalExpeditionsAllTime == 0) {
            \Log::info("Dashboard: No expeditions found, returning empty KPIs");
            return $this->getEmptyKPIs();
        }
        
        // Use all-time data instead of year-specific data for better results
        $totalExpeditions = $totalExpeditionsAllTime;
        \Log::info("Dashboard: Using all-time data for total expeditions: {$totalExpeditions}");
        
        // Calculate revenue and costs for all time
        \Log::info("Dashboard: Fetching all-time revenue...");
        $totalRevenue = $this->getAllTimeRevenue();
        $totalCost = $this->getAllTimeCost();
        
        \Log::info("Dashboard: Calculated totals", [
            'totalRevenue' => $totalRevenue,
            'totalCost' => $totalCost
        ]);
        
        $profitMargin = $totalRevenue > 0 ? (($totalRevenue - $totalCost) / $totalRevenue) * 100 : 0;
        \Log::info("Dashboard: Profit margin calculated: {$profitMargin}%");
        
        // Calculate on-time delivery rate (all time)
        \Log::info("Dashboard: Calculating on-time delivery rate...");
        $onTimeDeliveries = Expedition::where('eta', '>=', DB::raw('DATE(created_at)'))->count();
        $onTimeDelivery = $totalExpeditions > 0 ? ($onTimeDeliveries / $totalExpeditions) * 100 : 0;
        \Log::info("Dashboard: On-time delivery calculated", [
            'onTimeDeliveries' => $onTimeDeliveries,
            'totalExpeditions' => $totalExpeditions,
            'percentage' => $onTimeDelivery
        ]);
        
        // Calculate fleet utilization (all time)
        \Log::info("Dashboard: Calculating fleet utilization...");
        $activeFleets = Fleet::whereHas('expeditions')->count();
        $totalFleets = Fleet::count();
        $fleetUtilization = $totalFleets > 0 ? ($activeFleets / $totalFleets) * 100 : 0;
        \Log::info("Dashboard: Fleet utilization calculated", [
            'activeFleets' => $activeFleets,
            'totalFleets' => $totalFleets,
            'utilization' => $fleetUtilization
        ]);

        // Calculate total cancelled charges (all time)
        $totalCancelledCharge = Expedition::where('status', 'cancelled')
            ->join('expedition_charges', 'expeditions.id', '=', 'expedition_charges.expedition_id')
            ->sum(DB::raw('CAST(expedition_charges.amount AS UNSIGNED)'));
        
        // Calculate completed expeditions (all time)
        $completedExpeditions = Expedition::where('status', 'completed')->count();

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
     * Get all-time revenue (both fleet and vendor) - completed expeditions only.
     */
    private function getAllTimeRevenue(): int
    {
        // Fleet expeditions revenue (completed only)
        $fleetRevenue = Expedition::select('expeditions.id')
            ->where('expedition_type', 'fleet')
            ->where('status', 'completed')
            ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
            ->sum('expedition_cost_fleets.sales_amount');
        
        // Vendor expeditions revenue (completed only)
        $vendorRevenue = Expedition::select('expeditions.id')
            ->where('expedition_type', 'vendor')
            ->where('status', 'completed')
            ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
            ->sum('expedition_cost_vendors.sales_amount');
        
        return $fleetRevenue + $vendorRevenue;
    }

    /**
     * Get all-time cost (both fleet and vendor) - completed expeditions only.
     */
    private function getAllTimeCost(): int
    {
        // Fleet expeditions cost (completed only)
        $fleetCost = Expedition::select('expeditions.id')
            ->where('expedition_type', 'fleet')
            ->where('status', 'completed')
            ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
            ->sum('expedition_cost_fleets.total_cost');
        
        // Vendor expeditions cost (completed only)
        $vendorCost = Expedition::select('expeditions.id')
            ->where('expedition_type', 'vendor')
            ->where('status', 'completed')
            ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
            ->sum('expedition_cost_vendors.total_cost');
        
        return $fleetCost + $vendorCost;
    }

    /**
     * Get expedition status counts.
     */
    private function getExpeditionStatus(): array
    {
        $pending = Expedition::where('status', 'pending')->count();
        $inProgress = Expedition::where('status', 'in_progress')->count();
        $completed = Expedition::where('status', 'completed')->count();
        $cancelled = Expedition::where('status', 'cancelled')->count();
        $onHold = Expedition::where('status', 'on_hold')->count();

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
    private function getMonthlyRevenue(int $year): array
    {
        $months = [];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                      'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        // Check if there are any expeditions for this year
        $hasDataForYear = Expedition::whereYear('created_at', $year)->exists();
        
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
    private function getTopRoutes(int $month, int $year): array
    {
        // Get all routes with their performance data (completed expeditions only)
        $routes = Route::select('routes.id', 'routes.name')
            ->selectRaw('COUNT(expeditions.id) as total_expeditions')
            ->selectRaw('SUM(CASE WHEN expedition_cost_fleets.sales_amount IS NOT NULL THEN expedition_cost_fleets.sales_amount ELSE 0 END) as fleet_revenue')
            ->selectRaw('SUM(CASE WHEN expedition_cost_vendors.sales_amount IS NOT NULL THEN expedition_cost_vendors.sales_amount ELSE 0 END) as vendor_revenue')
            ->selectRaw('SUM(CASE WHEN expedition_cost_fleets.total_cost IS NOT NULL THEN expedition_cost_fleets.total_cost ELSE 0 END) as fleet_cost')
            ->selectRaw('SUM(CASE WHEN expedition_cost_vendors.total_cost IS NOT NULL THEN expedition_cost_vendors.total_cost ELSE 0 END) as vendor_cost')
            ->leftJoin('expeditions', 'routes.id', '=', 'expeditions.route_id')
            ->leftJoin('expedition_cost_fleets', function($join) use ($month, $year) {
                $join->on('expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'fleet')
                     ->where('expeditions.status', '=', 'completed')
                     ->whereMonth('expeditions.created_at', $month)
                     ->whereYear('expeditions.created_at', $year);
            })
            ->leftJoin('expedition_cost_vendors', function($join) use ($month, $year) {
                $join->on('expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'vendor')
                     ->where('expeditions.status', '=', 'completed')
                     ->whereMonth('expeditions.created_at', $month)
                     ->whereYear('expeditions.created_at', $year);
            })
            ->whereMonth('expeditions.created_at', $month)
            ->whereYear('expeditions.created_at', $year)
            ->where('expeditions.status', 'completed')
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
    private function getCostBreakdown(int $month, int $year): array
    {
        $breakdown = [];
        
        // Fleet costs
        $fleetTotalCost = ExpeditionCostFleet::select('expedition_cost_fleets.total_cost')
            ->join('expeditions', 'expedition_cost_fleets.expedition_id', '=', 'expeditions.id')
            ->whereMonth('expeditions.created_at', $month)
            ->whereYear('expeditions.created_at', $year)
            ->where('expeditions.expedition_type', 'fleet')
            ->sum('expedition_cost_fleets.total_cost');
        
        // Vendor costs
        $vendorTotalCost = ExpeditionCostVendor::select('expedition_cost_vendors.total_cost')
            ->join('expeditions', 'expedition_cost_vendors.expedition_id', '=', 'expeditions.id')
            ->whereMonth('expeditions.created_at', $month)
            ->whereYear('expeditions.created_at', $year)
            ->where('expeditions.expedition_type', 'vendor')
            ->sum('expedition_cost_vendors.total_cost');
        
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
                $amount = ExpeditionCostFleet::select('expedition_cost_fleets.id')
                    ->join('expeditions', 'expedition_cost_fleets.expedition_id', '=', 'expeditions.id')
                    ->whereMonth('expeditions.created_at', $month)
                    ->whereYear('expeditions.created_at', $year)
                    ->where('expeditions.expedition_type', 'fleet')
                    ->sum($field);
                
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
                $amount = ExpeditionCostVendor::select('expedition_cost_vendors.id')
                    ->join('expeditions', 'expedition_cost_vendors.expedition_id', '=', 'expeditions.id')
                    ->whereMonth('expeditions.created_at', $month)
                    ->whereYear('expeditions.created_at', $year)
                    ->where('expeditions.expedition_type', 'vendor')
                    ->sum($field);
                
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
    private function getFleetUtilization(): array
    {
        $totalFleets = Fleet::count();
        $activeFleets = Fleet::whereHas('expeditions', function($query) {
            $query->where('expeditions.created_at', '>=', Carbon::now()->subDays(30));
        })->count();
        
        $fleetTypes = FleetType::withCount(['fleets' => function($query) {
            $query->whereHas('expeditions', function($subQuery) {
                $subQuery->where('expeditions.created_at', '>=', Carbon::now()->subDays(30));
            });
        }])->get();
        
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
    private function getCustomerAnalytics(int $month, int $year): array
    {
        // Get all customers with their expedition data
        $customers = Customer::select('customers.id', 'customers.name')
            ->selectRaw('COUNT(expeditions.id) as total_expeditions')
            ->selectRaw('SUM(CASE WHEN expedition_cost_fleets.sales_amount IS NOT NULL THEN expedition_cost_fleets.sales_amount ELSE 0 END) as fleet_revenue')
            ->selectRaw('SUM(CASE WHEN expedition_cost_vendors.sales_amount IS NOT NULL THEN expedition_cost_vendors.sales_amount ELSE 0 END) as vendor_revenue')
            ->leftJoin('expeditions', 'customers.id', '=', 'expeditions.customer_id')
            ->leftJoin('expedition_cost_fleets', function($join) use ($month, $year) {
                $join->on('expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'fleet')
                     ->whereMonth('expeditions.created_at', $month)
                     ->whereYear('expeditions.created_at', $year);
            })
            ->leftJoin('expedition_cost_vendors', function($join) use ($month, $year) {
                $join->on('expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                     ->where('expeditions.expedition_type', '=', 'vendor')
                     ->whereMonth('expeditions.created_at', $month)
                     ->whereYear('expeditions.created_at', $year);
            })
            ->whereMonth('expeditions.created_at', $month)
            ->whereYear('expeditions.created_at', $year)
            ->groupBy('customers.id', 'customers.name')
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
            
        return [
            'topCustomers' => $customers,
            'totalCustomers' => Customer::count(),
            'activeCustomers' => Customer::whereHas('expeditions', function($query) use ($month, $year) {
                $query->whereMonth('expeditions.created_at', $month)->whereYear('expeditions.created_at', $year);
            })->count(),
        ];
    }

    /**
     * Get vendor performance data.
     */
    private function getVendorPerformance(int $month, int $year): array
    {
        $vendorStats = Vendor::select('vendors.company')
            ->selectRaw('COUNT(expeditions.id) as expedition_count')
            ->selectRaw('AVG(expedition_cost_vendors.vendor_cost) as avg_cost')
            ->join('expeditions', 'vendors.id', '=', 'expeditions.vendor_id')
            ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
            ->whereMonth('expeditions.created_at', $month)
            ->whereYear('expeditions.created_at', $year)
            ->groupBy('vendors.id', 'vendors.company')
            ->orderByDesc('expedition_count')
            ->limit(5)
            ->get();
            
        return [
            'vendorStats' => $vendorStats,
            'totalVendors' => Vendor::count(),
            'activeVendors' => Vendor::whereHas('expeditions', function($query) use ($month, $year) {
                $query->whereMonth('expeditions.created_at', $month)->whereYear('expeditions.created_at', $year);
            })->count(),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vendor;
use App\Models\Fleet;
use App\Models\Driver;
use App\Models\IndustrySector;
use App\Models\Order;
use App\Models\OrderCost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display the dashboard with comprehensive statistics.
     */
    public function index(Request $request): Response
    {
        try {
            // Get period filter from request
            $period = $request->get('period', 'this_month');
            [$startDate, $endDate] = $this->getDateRange($period);
            [$previousStartDate, $previousEndDate] = $this->getPreviousPeriodDateRange($period);

            // Calculate date range for previous period (for comparison)
            $previousPeriod = $this->getPreviousPeriod($period);
            [$prevStartDate, $prevEndDate] = $this->getDateRange($previousPeriod);

            // Get orders within date range
            $ordersQuery = Order::whereBetween('created_at', [$startDate, $endDate]);
            $previousOrdersQuery = Order::whereBetween('created_at', [$prevStartDate, $prevEndDate]);

            // Calculate KPI
            $totalSales = $ordersQuery->sum('sales_amount') ?? 0;
            $previousTotalSales = $previousOrdersQuery->sum('sales_amount') ?? 0;
            $salesChange = $previousTotalSales > 0 ? (($totalSales - $previousTotalSales) / $previousTotalSales) * 100 : 0;

            // Calculate total cost
            $totalCost = OrderCost::whereHas('order', function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->with('orderCostDetails')
            ->get()
            ->sum(function($oc) {
                return $oc->orderCostDetails->sum('amount') ?? 0;
            });

            $previousTotalCost = OrderCost::whereHas('order', function($q) use ($prevStartDate, $prevEndDate) {
                $q->whereBetween('created_at', [$prevStartDate, $prevEndDate]);
            })
            ->with('orderCostDetails')
            ->get()
            ->sum(function($oc) {
                return $oc->orderCostDetails->sum('amount') ?? 0;
            });

            $totalProfit = $totalSales - $totalCost;
            $previousTotalProfit = ($previousOrdersQuery->sum('sales_amount') ?? 0) - $previousTotalCost;
            $profitChange = $previousTotalProfit != 0 ? (($totalProfit - $previousTotalProfit) / abs($previousTotalProfit)) * 100 : 0;

            $profitMargin = $totalSales > 0 ? ($totalProfit / $totalSales) * 100 : 0;

            // Total orders count
            $totalOrders = $ordersQuery->count();
            $previousTotalOrders = $previousOrdersQuery->count();
            $ordersChange = $previousTotalOrders > 0 ? (($totalOrders - $previousTotalOrders) / $previousTotalOrders) * 100 : 0;

            // Average Order Value
            $averageOrderValue = $totalOrders > 0 ? ($totalSales / $totalOrders) : 0;

            // Order status distribution
            $orderStatusCount = $ordersQuery
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();

            // Sales trend (monthly) - database agnostic date formatting
            $driver = DB::connection()->getDriverName();
            if ($driver === 'sqlite') {
                $dateFormatExpression = 'strftime("%Y-%m", created_at)';
            } elseif ($driver === 'pgsql') {
                $dateFormatExpression = "to_char(created_at, 'YYYY-MM')";
            } else {
                // mysql / mariadb and others that support DATE_FORMAT
                $dateFormatExpression = 'DATE_FORMAT(created_at, "%Y-%m")';
            }

            $salesTrend = Order::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw("$dateFormatExpression as month, SUM(sales_amount) as total_sales, COUNT(*) as total_orders")
                ->groupByRaw($dateFormatExpression)
                ->orderByRaw($dateFormatExpression)
                ->get();

            // Cost trend (monthly) - calculate cost per month from orders
            // Get all orders in date range and calculate their costs
            $ordersForCost = Order::whereBetween('created_at', [$startDate, $endDate])
                ->with(['orderCosts.orderCostDetails'])
                ->get();
            
            $costTrend = $ordersForCost->groupBy(function($order) {
                return $order->created_at->format('Y-m');
            })->map(function($orders) {
                return $orders->sum(function($order) {
                    return $order->orderCosts->sum(function($oc) {
                        return $oc->orderCostDetails->sum('amount') ?? 0;
                    });
                });
            });

            // Revenue vs Cost Analysis (monthly)
            $revenueCostAnalysis = [];
            foreach ($salesTrend as $trend) {
                $month = $trend->month;
                $revenueCostAnalysis[$month] = [
                    'sales' => $trend->total_sales ?? 0,
                    'cost' => $costTrend->get($month, 0),
                    'profit' => ($trend->total_sales ?? 0) - $costTrend->get($month, 0),
                ];
            }

            // Payment status overview (orders only)
            $orderPaymentStatus = $ordersQuery
                ->selectRaw('payment_status, COUNT(*) as count')
                ->groupBy('payment_status')
                ->pluck('count', 'payment_status')
                ->toArray();

            // Top 5 Customers by Sales
            $topCustomers = Customer::withSum(['orders' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            }], 'sales_amount')
            ->withCount(['orders' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            }])
            ->having('orders_sum_sales_amount', '>', 0)
            ->orderBy('orders_sum_sales_amount', 'desc')
            ->take(5)
            ->get()
            ->map(function($customer) {
                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'total_sales' => $customer->orders_sum_sales_amount ?? 0,
                    'order_count' => $customer->orders_count ?? 0,
                ];
            });

            // Top 5 Vendors by Order Count
            $topVendors = Vendor::withCount(['orderCosts' => function($q) use ($startDate, $endDate) {
                $q->whereHas('order', function($oq) use ($startDate, $endDate) {
                    $oq->whereBetween('created_at', [$startDate, $endDate]);
                });
            }])
            ->with(['orderCosts' => function($q) use ($startDate, $endDate) {
                $q->whereHas('order', function($oq) use ($startDate, $endDate) {
                    $oq->whereBetween('created_at', [$startDate, $endDate]);
                })->with('orderCostDetails');
            }])
            ->having('order_costs_count', '>', 0)
            ->orderBy('order_costs_count', 'desc')
            ->take(5)
            ->get()
            ->map(function($vendor) {
                $totalCost = $vendor->orderCosts->sum(function($oc) {
                    return $oc->orderCostDetails->sum('amount') ?? 0;
                });
                return [
                    'id' => $vendor->id,
                    'name' => $vendor->company,
                    'order_count' => $vendor->order_costs_count ?? 0,
                    'total_cost' => $totalCost,
                ];
            });

            // Quick Statistics
            $activeOrders = $ordersQuery->whereIn('status', ['on_going', 'pick_up'])->count();
            $deliveredOrders = $ordersQuery->where('status', 'delivered')->count();
            $pendingOrders = $ordersQuery->whereIn('status', ['delivery_order', 'pick_up'])->count();
            $cancelledOrders = $ordersQuery->where('status', 'cancelled')->count();

            // Recent Orders
            $recentOrders = Order::with(['customer', 'industrySector', 'createdBy'])
                ->latest()
                ->take(10)
                ->get();

            // Alert Cards (Simplified - no notification system)
            // Stuck orders (in same status > 7 days)
            $stuckOrders = Order::whereRaw('DATEDIFF(NOW(), updated_at) > 7')
                ->whereIn('status', ['delivery_order', 'pick_up', 'on_going'])
                ->count();

            // Low margin orders (margin < 10%)
            $lowMarginOrders = $ordersQuery
                ->with(['orderCosts.orderCostDetails'])
                ->get()
                ->filter(function($order) {
                    $sales = $order->sales_amount ?? 0;
                    $cost = $order->orderCosts->sum(function($oc) {
                        return $oc->orderCostDetails->sum('amount') ?? 0;
                    });
                    $margin = $sales > 0 ? (($sales - $cost) / $sales) * 100 : 0;
                    return $margin < 10 && $margin > 0;
                })
                ->count();

            return Inertia::render('Dashboard', [
                'period' => $period,
                'dateRange' => [
                    'start' => $startDate->format('Y-m-d'),
                    'end' => $endDate->format('Y-m-d'),
                ],
                'kpi' => [
                    'total_sales' => $totalSales,
                    'sales_change' => round($salesChange, 2),
                    'total_profit' => $totalProfit,
                    'profit_change' => round($profitChange, 2),
                    'profit_margin' => round($profitMargin, 2),
                    'average_order_value' => round($averageOrderValue, 0),
                    'total_orders' => $totalOrders,
                    'orders_change' => round($ordersChange, 2),
                ],
                'orderStatusDistribution' => $orderStatusCount,
                'salesTrend' => $salesTrend->map(function($item) {
                    return [
                        'period' => $item->month,
                        'sales' => $item->total_sales ?? 0,
                        'orders' => $item->total_orders ?? 0,
                    ];
                }),
                'revenueCostAnalysis' => $revenueCostAnalysis,
                'paymentStatusOverview' => [
                    'orders' => $orderPaymentStatus,
                ],
                'topCustomers' => $topCustomers,
                'topVendors' => $topVendors,
                'quickStats' => [
                    'active_orders' => $activeOrders,
                    'delivered_orders' => $deliveredOrders,
                    'pending_orders' => $pendingOrders,
                    'cancelled_orders' => $cancelledOrders,
                ],
                'recentOrders' => $recentOrders,
                'alerts' => [
                    'stuck_orders' => $stuckOrders,
                    'low_margin_orders' => $lowMarginOrders,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Dashboard error: ' . $e->getMessage());

            return Inertia::render('Dashboard', [
                'period' => 'this_month',
                'dateRange' => [
                    'start' => now()->startOfMonth()->format('Y-m-d'),
                    'end' => now()->endOfMonth()->format('Y-m-d'),
                ],
                'error' => 'Unable to load dashboard data',
                'kpi' => [
                    'total_sales' => 0,
                    'sales_change' => 0,
                    'total_profit' => 0,
                    'profit_change' => 0,
                    'profit_margin' => 0,
                    'average_order_value' => 0,
                    'total_orders' => 0,
                    'orders_change' => 0,
                ],
                'orderStatusDistribution' => [],
                'salesTrend' => [],
                'revenueCostAnalysis' => [],
                'paymentStatusOverview' => ['orders' => []],
                'topCustomers' => [],
                'topVendors' => [],
                'quickStats' => [
                    'active_orders' => 0,
                    'delivered_orders' => 0,
                    'pending_orders' => 0,
                    'cancelled_orders' => 0,
                ],
                'recentOrders' => [],
                'alerts' => [
                    'stuck_orders' => 0,
                    'low_margin_orders' => 0,
                ],
            ]);
        }
    }

    /**
     * Get date range based on period filter
     */
    private function getDateRange(string $period): array
    {
        $now = Carbon::now();

        return match($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'last_week' => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last_month' => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'last_year' => [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            'last_6_months' => [$now->copy()->subMonths(6)->startOfMonth(), $now->copy()->endOfMonth()],
            'last_12_months' => [$now->copy()->subMonths(12)->startOfMonth(), $now->copy()->endOfMonth()],
            'all_time' => [Carbon::create(2020, 1, 1), $now],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    /**
     * Get previous period for comparison
     */
    private function getPreviousPeriod(string $period): string
    {
        return match($period) {
            'today' => 'yesterday',
            'this_week' => 'last_week',
            'last_week' => 'this_week',
            'this_month' => 'last_month',
            'last_month' => 'this_month',
            'this_year' => 'last_year',
            'last_year' => 'this_year',
            'last_6_months' => 'last_6_months',
            'last_12_months' => 'last_12_months',
            default => 'last_month',
        };
    }

    /**
     * Get previous period date range for comparison
     */
    private function getPreviousPeriodDateRange(string $period): array
    {
        $previousPeriod = $this->getPreviousPeriod($period);
        return $this->getDateRange($previousPeriod);
    }
}
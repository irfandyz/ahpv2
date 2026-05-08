<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceDebit;
use App\Models\Order;
use App\Models\OrderCost;
use App\Models\Overhead;
use App\Models\Vendor;
use App\Models\VendorOrderCredit;
use App\Models\VendorOrderCreditDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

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
            $totalCost = OrderCost::whereHas('order', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            })
                ->with('orderCostDetails')
                ->get()
                ->sum(function ($oc) {
                    return $oc->orderCostDetails->sum('amount') ?? 0;
                });

            $previousTotalCost = OrderCost::whereHas('order', function ($q) use ($prevStartDate, $prevEndDate) {
                $q->whereBetween('created_at', [$prevStartDate, $prevEndDate]);
            })
                ->with('orderCostDetails')
                ->get()
                ->sum(function ($oc) {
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

            // Sales trend & revenue vs cost: satu sumber order + bucket sama (timezone app),
            // granularitas mengikuti filter periode (harian vs bulanan).
            $ordersForTrends = Order::query()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->with(['orderCosts.orderCostDetails'])
                ->get();

            [$salesTrendMapped, $revenueCostAnalysis] = $this->buildTrendsFromOrders($ordersForTrends, $period);

            // Payment status overview (orders only)
            $orderPaymentStatus = $ordersQuery
                ->selectRaw('payment_status, COUNT(*) as count')
                ->groupBy('payment_status')
                ->pluck('count', 'payment_status')
                ->toArray();

            // Top 5 Customers by Sales
            $topCustomers = Customer::withSum(['orders' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            }], 'sales_amount')
                ->withCount(['orders' => function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('created_at', [$startDate, $endDate]);
                }])
                ->having('orders_sum_sales_amount', '>', 0)
                ->orderBy('orders_sum_sales_amount', 'desc')
                ->take(5)
                ->get()
                ->map(function ($customer) {
                    return [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'total_sales' => $customer->orders_sum_sales_amount ?? 0,
                        'order_count' => $customer->orders_count ?? 0,
                    ];
                });

            // Top 5 Vendors by Order Count
            $topVendors = Vendor::withCount(['orderCosts' => function ($q) use ($startDate, $endDate) {
                $q->whereHas('order', function ($oq) use ($startDate, $endDate) {
                    $oq->whereBetween('created_at', [$startDate, $endDate]);
                });
            }])
                ->with(['orderCosts' => function ($q) use ($startDate, $endDate) {
                    $q->whereHas('order', function ($oq) use ($startDate, $endDate) {
                        $oq->whereBetween('created_at', [$startDate, $endDate]);
                    })->with('orderCostDetails');
                }])
                ->having('order_costs_count', '>', 0)
                ->orderBy('order_costs_count', 'desc')
                ->take(5)
                ->get()
                ->map(function ($vendor) {
                    $totalCost = $vendor->orderCosts->sum(function ($oc) {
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

            // =========================
            // Finance: Debits (Invoices / AR)
            // =========================
            $invoicesBase = Invoice::query()->whereBetween('invoices.date', [$startDate->toDateString(), $endDate->toDateString()]);

            $invoiceAgg = (clone $invoicesBase)
                ->leftJoin('invoice_debits', 'invoices.id', '=', 'invoice_debits.invoice_id')
                ->selectRaw('invoices.id, invoices.date, invoices.due_date, invoices.total_amount, COALESCE(SUM(invoice_debits.amount), 0) as paid_amount')
                ->groupBy('invoices.id', 'invoices.date', 'invoices.due_date', 'invoices.total_amount')
                ->get();

            $arTotalInvoices = $invoiceAgg->count();
            $arTotalBilled = (int) $invoiceAgg->sum('total_amount');
            $arTotalPaid = (int) $invoiceAgg->sum('paid_amount');
            $arTotalOutstanding = max(0, $arTotalBilled - $arTotalPaid);

            $arAging = [
                '0_7' => ['count' => 0, 'amount' => 0],
                '8_30' => ['count' => 0, 'amount' => 0],
                '31_60' => ['count' => 0, 'amount' => 0],
                'gt_60' => ['count' => 0, 'amount' => 0],
            ];

            $arOverdueCount = 0;
            $today = Carbon::today();

            foreach ($invoiceAgg as $inv) {
                $remaining = max(0, (int) $inv->total_amount - (int) $inv->paid_amount);
                if ($remaining <= 0) {
                    continue;
                }

                $due = Carbon::parse($inv->date)->addDays((int) ($inv->due_date ?? 0));
                $daysOverdue = $due->isPast() ? $due->diffInDays($today) : 0;
                if ($daysOverdue > 0) {
                    $arOverdueCount++;
                }

                if ($daysOverdue <= 7) {
                    $key = '0_7';
                } elseif ($daysOverdue <= 30) {
                    $key = '8_30';
                } elseif ($daysOverdue <= 60) {
                    $key = '31_60';
                } else {
                    $key = 'gt_60';
                }

                $arAging[$key]['count'] += 1;
                $arAging[$key]['amount'] += $remaining;
            }

            // Recent invoices
            $recentInvoices = Invoice::with('customer:id,name')
                ->latest()
                ->take(6)
                ->get()
                ->map(function ($invoice) {
                    $paid = (int) $invoice->invoiceDebits()->sum('amount');
                    $remaining = max(0, (int) $invoice->total_amount - $paid);

                    return [
                        'id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'date' => optional($invoice->date)->format('Y-m-d'),
                        'status' => $invoice->status,
                        'customer' => ['name' => $invoice->customer?->name],
                        'total_amount' => (int) $invoice->total_amount,
                        'paid_amount' => $paid,
                        'remaining_amount' => $remaining,
                    ];
                });

            // =========================
            // Finance: Credits (VOC / AP)
            // =========================
            $vocsBase = VendorOrderCredit::query()->whereBetween('created_at', [$startDate, $endDate]);

            $apTotalVocs = (int) (clone $vocsBase)->count();
            $apTotalCost = (int) (clone $vocsBase)->sum('total_cost');
            $apTotalPaid = (int) VendorOrderCreditDetail::whereHas('vendorOrderCredit', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            })->whereNotNull('approved_at')->sum('amount');
            $apTotalOutstanding = max(0, $apTotalCost - $apTotalPaid);

            $apAging = [
                '0_7' => ['count' => 0, 'amount' => 0],
                '8_30' => ['count' => 0, 'amount' => 0],
                '31_60' => ['count' => 0, 'amount' => 0],
                'gt_60' => ['count' => 0, 'amount' => 0],
            ];

            $vocList = (clone $vocsBase)->with('vendorOrderCreditDetails')->get();
            foreach ($vocList as $voc) {
                $remaining = max(0, (int) $voc->total_cost - (int) $voc->total_paid);
                if ($remaining <= 0) {
                    continue;
                }

                $days = $voc->created_at ? $voc->created_at->diffInDays($today) : 0;
                if ($days <= 7) {
                    $key = '0_7';
                } elseif ($days <= 30) {
                    $key = '8_30';
                } elseif ($days <= 60) {
                    $key = '31_60';
                } else {
                    $key = 'gt_60';
                }

                $apAging[$key]['count'] += 1;
                $apAging[$key]['amount'] += $remaining;
            }

            $recentCredits = VendorOrderCredit::query()
                ->with(['vendorOrderCreditCostOrders.orderCost.vendor'])
                ->latest()
                ->take(6)
                ->get()
                ->map(function (VendorOrderCredit $voc) {
                    $vendor = $voc->vendor;

                    return [
                        'id' => $voc->id,
                        'invoice_number' => $voc->invoice_number,
                        'created_at' => optional($voc->created_at)->toIso8601String(),
                        'status' => $voc->status,
                        'total_cost' => (int) $voc->total_cost,
                        'total_paid' => (int) $voc->total_paid,
                        'remaining_amount' => (int) $voc->remaining_amount,
                        'vendor' => $vendor ? ['name' => $vendor->company] : null,
                    ];
                });

            // =========================
            // Overhead
            // =========================
            $overheadBase = Overhead::query()->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
            $overheadTotal = (int) (clone $overheadBase)->sum('amount');

            $overheadByCategory = (clone $overheadBase)
                ->join('overhead_categories', 'overheads.overhead_category_id', '=', 'overhead_categories.id')
                ->selectRaw('overhead_categories.id, overhead_categories.name, overhead_categories.color, SUM(overheads.amount) as total, COUNT(overheads.id) as total_transactions')
                ->groupBy('overhead_categories.id', 'overhead_categories.name', 'overhead_categories.color')
                ->orderByDesc('total')
                ->take(8)
                ->get()
                ->map(function ($row) {
                    return [
                        'id' => (int) $row->id,
                        'name' => $row->name,
                        'color' => $row->color,
                        'total' => (int) $row->total,
                        'total_transactions' => (int) $row->total_transactions,
                    ];
                });

            // =========================
            // Cash movement (monthly)
            // =========================
            $driver2 = DB::connection()->getDriverName();
            if ($driver2 === 'sqlite') {
                $monthExpr = 'strftime("%Y-%m", date)';
            } elseif ($driver2 === 'pgsql') {
                $monthExpr = "to_char(date, 'YYYY-MM')";
            } else {
                $monthExpr = 'DATE_FORMAT(date, "%Y-%m")';
            }

            $cashIn = InvoiceDebit::query()
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
                ->selectRaw("$monthExpr as period, SUM(amount) as total")
                ->groupByRaw($monthExpr)
                ->orderByRaw($monthExpr)
                ->get();

            $cashOutVoc = VendorOrderCreditDetail::query()
                ->whereNotNull('approved_at')
                ->whereBetween('approved_at', [$startDate->toDateString(), $endDate->toDateString()])
                ->selectRaw("$monthExpr as period, SUM(amount) as total")
                ->groupByRaw($monthExpr)
                ->orderByRaw($monthExpr)
                ->get();

            $cashOutOverhead = (clone $overheadBase)
                ->selectRaw("$monthExpr as period, SUM(amount) as total")
                ->groupByRaw($monthExpr)
                ->orderByRaw($monthExpr)
                ->get();

            $cashMovementIndex = [];
            foreach ($cashIn as $r) {
                $cashMovementIndex[$r->period] = $cashMovementIndex[$r->period] ?? ['cash_in' => 0, 'cash_out_voc' => 0, 'overhead' => 0];
                $cashMovementIndex[$r->period]['cash_in'] = (int) $r->total;
            }
            foreach ($cashOutVoc as $r) {
                $cashMovementIndex[$r->period] = $cashMovementIndex[$r->period] ?? ['cash_in' => 0, 'cash_out_voc' => 0, 'overhead' => 0];
                $cashMovementIndex[$r->period]['cash_out_voc'] = (int) $r->total;
            }
            foreach ($cashOutOverhead as $r) {
                $cashMovementIndex[$r->period] = $cashMovementIndex[$r->period] ?? ['cash_in' => 0, 'cash_out_voc' => 0, 'overhead' => 0];
                $cashMovementIndex[$r->period]['overhead'] = (int) $r->total;
            }
            ksort($cashMovementIndex);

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
                ->filter(function ($order) {
                    $sales = $order->sales_amount ?? 0;
                    $cost = $order->orderCosts->sum(function ($oc) {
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
                'salesTrend' => $salesTrendMapped,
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
                'finance' => [
                    'ar' => [
                        'total_invoices' => $arTotalInvoices,
                        'total_billed' => $arTotalBilled,
                        'total_paid' => $arTotalPaid,
                        'total_outstanding' => $arTotalOutstanding,
                        'overdue_count' => $arOverdueCount,
                        'aging' => $arAging,
                    ],
                    'ap' => [
                        'total_vocs' => $apTotalVocs,
                        'total_cost' => $apTotalCost,
                        'total_paid' => $apTotalPaid,
                        'total_outstanding' => $apTotalOutstanding,
                        'aging' => $apAging,
                    ],
                    'overhead' => [
                        'total_amount' => $overheadTotal,
                        'by_category' => $overheadByCategory,
                    ],
                    'cash_movement' => collect($cashMovementIndex)->map(function ($v, $k) {
                        return [
                            'period' => $k,
                            'cash_in' => (int) $v['cash_in'],
                            'cash_out_voc' => (int) $v['cash_out_voc'],
                            'overhead' => (int) $v['overhead'],
                        ];
                    })->values(),
                    'recent_invoices' => $recentInvoices,
                    'recent_credits' => $recentCredits,
                ],
                'recentOrders' => $recentOrders,
                'alerts' => [
                    'stuck_orders' => $stuckOrders,
                    'low_margin_orders' => $lowMarginOrders,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Dashboard error: '.$e->getMessage());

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
                'finance' => [
                    'ar' => [
                        'total_invoices' => 0,
                        'total_billed' => 0,
                        'total_paid' => 0,
                        'total_outstanding' => 0,
                        'overdue_count' => 0,
                        'aging' => [
                            '0_7' => ['count' => 0, 'amount' => 0],
                            '8_30' => ['count' => 0, 'amount' => 0],
                            '31_60' => ['count' => 0, 'amount' => 0],
                            'gt_60' => ['count' => 0, 'amount' => 0],
                        ],
                    ],
                    'ap' => [
                        'total_vocs' => 0,
                        'total_cost' => 0,
                        'total_paid' => 0,
                        'total_outstanding' => 0,
                        'aging' => [
                            '0_7' => ['count' => 0, 'amount' => 0],
                            '8_30' => ['count' => 0, 'amount' => 0],
                            '31_60' => ['count' => 0, 'amount' => 0],
                            'gt_60' => ['count' => 0, 'amount' => 0],
                        ],
                    ],
                    'overhead' => [
                        'total_amount' => 0,
                        'by_category' => [],
                    ],
                    'cash_movement' => [],
                    'recent_invoices' => [],
                    'recent_credits' => [],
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

        return match ($period) {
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
        return match ($period) {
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

    /**
     * Kunci bucket untuk chart trend mengikuti filter dashboard.
     * Rentang pendek: per hari (Y-m-d). Rentang panjang: per bulan (Y-m).
     */
    private function trendBucketKey(Carbon $dt, string $period): string
    {
        $tz = config('app.timezone');
        $local = $dt->copy()->timezone($tz);

        return match ($period) {
            'this_year', 'last_year', 'last_6_months', 'last_12_months', 'all_time' => $local->format('Y-m'),
            default => $local->format('Y-m-d'),
        };
    }

    /**
     * Sales trend + revenue vs cost dari kumpulan order yang sama (sales & cost selaras per bucket).
     *
     * @param  \Illuminate\Support\Collection<int, Order>  $orders
     * @return array{0: array<int, array{period: string, sales: int, orders: int}>, 1: array<string, array{sales: int, cost: int, profit: int}>}
     */
    private function buildTrendsFromOrders(\Illuminate\Support\Collection $orders, string $period): array
    {
        $salesByBucket = [];
        $costByBucket = [];
        $ordersCountByBucket = [];

        foreach ($orders as $order) {
            $created = $order->created_at;
            if (! $created instanceof Carbon) {
                $created = Carbon::parse((string) $created);
            }
            $key = $this->trendBucketKey($created, $period);

            $sales = (int) ($order->sales_amount ?? 0);
            $salesByBucket[$key] = ($salesByBucket[$key] ?? 0) + $sales;
            $ordersCountByBucket[$key] = ($ordersCountByBucket[$key] ?? 0) + 1;

            $cost = (int) $order->orderCosts->sum(function ($oc) {
                return (int) ($oc->orderCostDetails->sum('amount') ?? 0);
            });
            $costByBucket[$key] = ($costByBucket[$key] ?? 0) + $cost;
        }

        $allKeys = collect(array_keys($salesByBucket))
            ->merge(array_keys($costByBucket))
            ->unique()
            ->sort()
            ->values();

        $salesTrendMapped = [];
        $revenueCostAnalysis = [];

        foreach ($allKeys as $key) {
            $sales = (int) ($salesByBucket[$key] ?? 0);
            $cost = (int) ($costByBucket[$key] ?? 0);
            $cnt = (int) ($ordersCountByBucket[$key] ?? 0);

            $salesTrendMapped[] = [
                'period' => $key,
                'sales' => $sales,
                'orders' => $cnt,
            ];
            $revenueCostAnalysis[$key] = [
                'sales' => $sales,
                'cost' => $cost,
                'profit' => $sales - $cost,
            ];
        }

        return [$salesTrendMapped, $revenueCostAnalysis];
    }
}

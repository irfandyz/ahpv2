<?php

namespace App\Http\Controllers;

use App\Models\Expedition;
use App\Models\ExpeditionCostFleet;
use App\Models\ExpeditionCostVendor;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\Fleet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    public function index()
    {
        return inertia('Analytics/Index');
    }

    public function getCostVsSales(Request $request)
    {
        $period = $request->get('period', 'month'); // month, year, select_month, select_year, all, custom
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $selectedMonth = $request->get('selected_month');
        $selectedYear = $request->get('selected_year');

        $query = Expedition::query()
            ->with(['vendorCosts', 'fleetCosts', 'customer'])
            ->where('status', 'completed');

        if ($startDate && $endDate) {
            // Custom range filter
            $query->whereBetween('etd', [$startDate, $endDate]);
        } elseif ($selectedMonth) {
            // Select month filter (format: YYYY-MM)
            $year = substr($selectedMonth, 0, 4);
            $month = substr($selectedMonth, 5, 2);
            $query->whereYear('etd', $year)
                  ->whereMonth('etd', $month);
        } elseif ($selectedYear) {
            // Select year filter
            $query->whereYear('etd', $selectedYear);
        } elseif ($period === 'month') {
            // This month
            $query->whereYear('etd', Carbon::now()->year)
                  ->whereMonth('etd', Carbon::now()->month);
        } elseif ($period === 'year') {
            // This year
            $query->whereYear('etd', Carbon::now()->year);
        }
        // For 'all' period, no date filter applied

        $expeditions = $query->get();

        $totalSales = 0;
        $totalCost = 0;
        $totalTax = 0;
        $monthlyData = [];
        $yearlyData = [];

        foreach ($expeditions as $expedition) {
            $sales = 0;
            $cost = 0;
            $tax = 0;
            $tax = 0;

            if ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
                $sales = $expedition->vendorCosts->sales_amount ?? 0;
                $cost = $expedition->vendorCosts->total_cost ?? 0;
                $taxPercentage = $expedition->vendorCosts->tax_percentage ?? 11;
                $profitPreTax = $sales - $cost;
                $tax = ($profitPreTax > 0) ? ($profitPreTax * $taxPercentage) / 100 : 0;
            } elseif ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
                $sales = $expedition->fleetCosts->sales_amount ?? 0;
                $cost = $expedition->fleetCosts->total_cost ?? 0;
                $taxPercentage = $expedition->fleetCosts->tax_percentage ?? 11;
                $profitPreTax = $sales - $cost;
                $tax = ($profitPreTax > 0) ? ($profitPreTax * $taxPercentage) / 100 : 0;
            }

            $totalSales += $sales;
            $totalCost += $cost;
            $totalTax += $tax;

            // Group by month
            $month = Carbon::parse($expedition->etd)->format('Y-m');
            if (!isset($monthlyData[$month])) {
                $monthlyData[$month] = ['sales' => 0, 'cost' => 0, 'tax' => 0];
            }
            $monthlyData[$month]['sales'] += $sales;
            $monthlyData[$month]['cost'] += $cost;
            $monthlyData[$month]['tax'] += $tax;

            // Group by year
            $year = Carbon::parse($expedition->etd)->format('Y');
            if (!isset($yearlyData[$year])) {
                $yearlyData[$year] = ['sales' => 0, 'cost' => 0, 'tax' => 0];
            }
            $yearlyData[$year]['sales'] += $sales;
            $yearlyData[$year]['cost'] += $cost;
            $yearlyData[$year]['tax'] += $tax;
        }

        $profit = ($totalSales - $totalCost) - $totalTax;
        $profitMargin = $totalSales > 0 ? ($profit / $totalSales) * 100 : 0;

        return response()->json([
            'data' => [
                'summary' => [
                    'total_sales' => $totalSales,
                    'total_cost' => $totalCost,
                    'total_tax' => $totalTax,
                    'profit' => $profit,
                    'profit_margin' => round($profitMargin, 2)
                ],
                'monthly_data' => $monthlyData,
                'yearly_data' => $yearlyData,
                'period' => $period
            ]
        ]);
    }

    public function getVendorFleetComparison(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $selectedMonth = $request->get('selected_month');
        $selectedYear = $request->get('selected_year');

        $query = Expedition::query()
            ->with(['vendorCosts', 'fleetCosts', 'vendor', 'fleet.fleetType'])
            ->where('status', 'completed');

        if ($startDate && $endDate) {
            // Custom range filter
            $query->whereBetween('etd', [$startDate, $endDate]);
        } elseif ($selectedMonth) {
            // Select month filter (format: YYYY-MM)
            $year = substr($selectedMonth, 0, 4);
            $month = substr($selectedMonth, 5, 2);
            $query->whereYear('etd', $year)
                  ->whereMonth('etd', $month);
        } elseif ($selectedYear) {
            // Select year filter
            $query->whereYear('etd', $selectedYear);
        } elseif ($period === 'month') {
            // This month
            $query->whereYear('etd', Carbon::now()->year)
                  ->whereMonth('etd', Carbon::now()->month);
        } elseif ($period === 'year') {
            // This year
            $query->whereYear('etd', Carbon::now()->year);
        }
        // For 'all' period, no date filter applied

        $expeditions = $query->get();

        $vendorCosts = [];
        $fleetCosts = [];
        $totalVendorTax = 0;
        $totalFleetTax = 0;

        foreach ($expeditions as $expedition) {
            if ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
                $vendorName = $expedition->vendor->company ?? 'Unknown Vendor';
                $cost = $expedition->vendorCosts->total_cost ?? 0;
                $taxPercentage = $expedition->vendorCosts->tax_percentage ?? 11;
                $vendorProfitPreTax = ($expedition->vendorCosts->sales_amount ?? 0) - $cost;
                $totalVendorTax += $vendorProfitPreTax > 0 ? ($vendorProfitPreTax * $taxPercentage) / 100 : 0;
                
                if (!isset($vendorCosts[$vendorName])) {
                    $vendorCosts[$vendorName] = 0;
                }
                $vendorCosts[$vendorName] += $cost;
            } elseif ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
                $fleetName = $expedition->fleet->plate_number ?? 'Unknown Fleet';
                $cost = $expedition->fleetCosts->total_cost ?? 0;
                $taxPercentage = $expedition->fleetCosts->tax_percentage ?? 11;
                $fleetProfitPreTax = ($expedition->fleetCosts->sales_amount ?? 0) - $cost;
                $totalFleetTax += $fleetProfitPreTax > 0 ? ($fleetProfitPreTax * $taxPercentage) / 100 : 0;
                
                if (!isset($fleetCosts[$fleetName])) {
                    $fleetCosts[$fleetName] = 0;
                }
                $fleetCosts[$fleetName] += $cost;
            }
        }

        // Sort by cost descending
        arsort($vendorCosts);
        arsort($fleetCosts);

        // Group small vendors into "Others" if they have less than 5% of total cost
        $totalVendorCost = array_sum($vendorCosts);
        $vendorThreshold = $totalVendorCost * 0.05;
        
        $topVendors = [];
        $otherVendorCost = 0;
        
        foreach ($vendorCosts as $vendor => $cost) {
            if ($cost >= $vendorThreshold) {
                $topVendors[] = [
                    'name' => $vendor,
                    'cost' => $cost,
                    'percentage' => round(($cost / $totalVendorCost) * 100, 2)
                ];
            } else {
                $otherVendorCost += $cost;
            }
        }

        if ($otherVendorCost > 0) {
            $topVendors[] = [
                'name' => 'Others',
                'cost' => $otherVendorCost,
                'percentage' => round(($otherVendorCost / $totalVendorCost) * 100, 2)
            ];
        }

        // Group small fleets into "Others" if they have less than 5% of total cost
        $totalFleetCost = array_sum($fleetCosts);
        $fleetThreshold = $totalFleetCost * 0.05;
        
        $topFleets = [];
        $otherFleetCost = 0;
        
        foreach ($fleetCosts as $fleet => $cost) {
            if ($cost >= $fleetThreshold) {
                $topFleets[] = [
                    'name' => $fleet,
                    'cost' => $cost,
                    'percentage' => round(($cost / $totalFleetCost) * 100, 2)
                ];
            } else {
                $otherFleetCost += $cost;
            }
        }

        if ($otherFleetCost > 0) {
            $topFleets[] = [
                'name' => 'Others',
                'cost' => $otherFleetCost,
                'percentage' => round(($otherFleetCost / $totalFleetCost) * 100, 2)
            ];
        }

        return response()->json([
            'data' => [
                'vendors' => $topVendors,
                'fleets' => $topFleets,
                'total_vendor_cost' => $totalVendorCost,
                'total_fleet_cost' => $totalFleetCost,
                'total_vendor_tax' => $totalVendorTax,
                'total_fleet_tax' => $totalFleetTax
            ]
        ]);
    }

    public function getCustomerSalesRanking(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $selectedMonth = $request->get('selected_month');
        $selectedYear = $request->get('selected_year');
        $limit = $request->get('limit', 10);

        $query = Expedition::query()
            ->with(['vendorCosts', 'fleetCosts', 'customer'])
            ->where('status', 'completed');

        if ($startDate && $endDate) {
            // Custom range filter
            $query->whereBetween('etd', [$startDate, $endDate]);
        } elseif ($selectedMonth) {
            // Select month filter (format: YYYY-MM)
            $year = substr($selectedMonth, 0, 4);
            $month = substr($selectedMonth, 5, 2);
            $query->whereYear('etd', $year)
                  ->whereMonth('etd', $month);
        } elseif ($selectedYear) {
            // Select year filter
            $query->whereYear('etd', $selectedYear);
        } elseif ($period === 'month') {
            // This month
            $query->whereYear('etd', Carbon::now()->year)
                  ->whereMonth('etd', Carbon::now()->month);
        } elseif ($period === 'year') {
            // This year
            $query->whereYear('etd', Carbon::now()->year);
        }
        // For 'all' period, no date filter applied

        $expeditions = $query->get();

        $customerSales = [];
        $totalTax = 0;

        foreach ($expeditions as $expedition) {
            $sales = 0;
            $tax = 0;

            if ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
                $sales = $expedition->vendorCosts->sales_amount ?? 0;
                $taxPercentage = $expedition->vendorCosts->tax_percentage ?? 11;
                $profitPreTax = $sales - ($expedition->vendorCosts->total_cost ?? 0);
                $tax = $profitPreTax > 0 ? ($profitPreTax * $taxPercentage) / 100 : 0;
            } elseif ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
                $sales = $expedition->fleetCosts->sales_amount ?? 0;
                $taxPercentage = $expedition->fleetCosts->tax_percentage ?? 11;
                $profitPreTax = $sales - ($expedition->fleetCosts->total_cost ?? 0);
                $tax = $profitPreTax > 0 ? ($profitPreTax * $taxPercentage) / 100 : 0;
            }

            $customerName = $expedition->customer->name ?? 'Unknown Customer';
            
            if (!isset($customerSales[$customerName])) {
                $customerSales[$customerName] = [
                    'name' => $customerName,
                    'total_sales' => 0,
                    'expedition_count' => 0
                ];
            }
            
            $customerSales[$customerName]['total_sales'] += $sales;
            $customerSales[$customerName]['expedition_count']++;
            $totalTax += $tax;
        }

        // Sort by total sales descending
        usort($customerSales, function($a, $b) {
            return $b['total_sales'] - $a['total_sales'];
        });

        // Take top customers
        $topCustomers = array_slice($customerSales, 0, $limit);

        // Calculate total sales for percentage
        $totalSales = array_sum(array_column($customerSales, 'total_sales'));

        foreach ($topCustomers as &$customer) {
            $customer['percentage'] = $totalSales > 0 ? round(($customer['total_sales'] / $totalSales) * 100, 2) : 0;
        }

        return response()->json([
            'data' => [
                'customers' => $topCustomers,
                'total_sales' => $totalSales,
                'total_tax' => $totalTax
            ]
        ]);
    }

    public function getTrendData(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $selectedMonth = $request->get('selected_month');
        $selectedYear = $request->get('selected_year');

        $query = Expedition::query()
            ->with(['vendorCosts', 'fleetCosts'])
            ->where('status', 'completed');

        if ($startDate && $endDate) {
            // Custom range filter
            $query->whereBetween('etd', [$startDate, $endDate]);
        } elseif ($selectedMonth) {
            // Select month filter (format: YYYY-MM)
            $year = substr($selectedMonth, 0, 4);
            $month = substr($selectedMonth, 5, 2);
            $query->whereYear('etd', $year)
                  ->whereMonth('etd', $month);
        } elseif ($selectedYear) {
            // Select year filter
            $query->whereYear('etd', $selectedYear);
        } elseif ($period === 'month') {
            // This month
            $query->whereYear('etd', Carbon::now()->year);
        } elseif ($period === 'year') {
            // This year
            $query->whereYear('etd', Carbon::now()->year);
        }
        // For 'all' period, no date filter applied

        $expeditions = $query->get();

        $trendData = [];

        foreach ($expeditions as $expedition) {
            $sales = 0;
            $cost = 0;

            if ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
                $sales = $expedition->vendorCosts->sales_amount ?? 0;
                $cost = $expedition->vendorCosts->total_cost ?? 0;
                $taxPercentage = $expedition->vendorCosts->tax_percentage ?? 11;
                $tax = ($sales * $taxPercentage) / 100;
            } elseif ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
                $sales = $expedition->fleetCosts->sales_amount ?? 0;
                $cost = $expedition->fleetCosts->total_cost ?? 0;
                $taxPercentage = $expedition->fleetCosts->tax_percentage ?? 11;
                $tax = ($sales * $taxPercentage) / 100;
            }

            // Always group by month for better trend visualization
            $dateKey = Carbon::parse($expedition->etd)->format('Y-m');

            if (!isset($trendData[$dateKey])) {
                $trendData[$dateKey] = [
                    'period' => $dateKey,
                    'sales' => 0,
                    'cost' => 0,
                    'profit' => 0,
                    'count' => 0
                ];
            }

            $trendData[$dateKey]['sales'] += $sales;
            $trendData[$dateKey]['cost'] += $cost;
            $trendData[$dateKey]['profit'] += (($sales - $cost) - $tax);
            $trendData[$dateKey]['count']++;
        }

        // Sort by period
        ksort($trendData);

        // Format period labels for better display
        foreach ($trendData as &$data) {
            $year = substr($data['period'], 0, 4);
            $month = substr($data['period'], 5, 2);
            $monthName = Carbon::create($year, $month, 1)->format('M Y');
            $data['period_label'] = $monthName;
        }

        return response()->json([
            'data' => [
                'trend_data' => array_values($trendData),
                'period' => 'monthly', // Always monthly for trend chart
                'period_labels' => array_column($trendData, 'period_label')
            ]
        ]);
    }
}

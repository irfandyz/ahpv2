<?php

namespace App\Http\Controllers;

use App\Exports\ProfitLossReportExport;
use App\Models\Order;
use App\Models\Overhead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class ProfitLossReportController extends Controller
{
    public function index(Request $request): Response
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if (! $startDate || ! $endDate) {
            $startDate = now()->startOfMonth()->toDateString();
            $endDate = now()->endOfMonth()->toDateString();
        }

        $months = $this->buildProfitLoss($startDate, $endDate);

        return Inertia::render('Reports/ProfitLoss', [
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'months' => $months,
        ]);
    }

    public function exportExcel(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $months = $this->buildProfitLoss($startDate, $endDate);
        $totals = $this->computeTotals($months);

        $filename = sprintf('profit-loss-%s-to-%s.csv', $startDate, $endDate);

        return Excel::download(new ProfitLossReportExport($months, $totals, $startDate, $endDate), $filename, \Maatwebsite\Excel\Excel::CSV);
    }

    public function exportPdf(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $months = $this->buildProfitLoss($startDate, $endDate);
        $totals = $this->computeTotals($months);

        $pdf = Pdf::loadView('reports.profit-loss-pdf', [
            'months' => $months,
            'totals' => $totals,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ])->setPaper('a4', 'landscape');

        $filename = sprintf('profit-loss-%s-to-%s.pdf', $startDate, $endDate);

        return $pdf->download($filename);
    }

    /**
     * Revenue: from orders.sales_amount (created_at month).
     * COGS: from order_cost_details.amount grouped vendor vs internal (order_costs.type).
     * Mixed order: revenue split proportionally by vendor vs internal cost share.
     * Overhead: split by expense_type (cogs vs opex), grouped by overhead.date month.
     */
    private function buildProfitLoss(string $startDate, string $endDate): array
    {
        $driver = DB::connection()->getDriverName();
        $monthExprOrders = $driver === 'sqlite'
            ? 'strftime("%Y-%m", created_at)'
            : ($driver === 'pgsql' ? "to_char(created_at, 'YYYY-MM')" : 'DATE_FORMAT(created_at, "%Y-%m")');

        $monthExprDate = $driver === 'sqlite'
            ? 'strftime("%Y-%m", date)'
            : ($driver === 'pgsql' ? "to_char(date, 'YYYY-MM')" : 'DATE_FORMAT(date, "%Y-%m")');

        // Pull per-order vendor/internal cost for the period (orders created_at filter).
        $orderCostByOrder = DB::table('orders')
            ->leftJoin('order_costs', 'orders.id', '=', 'order_costs.order_id')
            ->leftJoin('order_cost_details', 'order_costs.id', '=', 'order_cost_details.order_cost_id')
            ->whereBetween('orders.created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->selectRaw('orders.id as order_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN order_costs.type = 'vendor' THEN order_cost_details.amount ELSE 0 END), 0) as vendor_cost")
            ->selectRaw("COALESCE(SUM(CASE WHEN order_costs.type <> 'vendor' OR order_costs.type IS NULL THEN order_cost_details.amount ELSE 0 END), 0) as internal_cost")
            ->groupBy('orders.id')
            ->get()
            ->keyBy('order_id');

        // Pull orders in period with sales and month.
        $orders = Order::query()
            ->whereBetween('created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->select('id', 'sales_amount', 'created_at')
            ->get();

        $monthsIndex = [];

        foreach ($orders as $order) {
            $period = $order->created_at->format('Y-m');
            $monthsIndex[$period] = $monthsIndex[$period] ?? [
                'period' => $period,
                'revenue_internal' => 0,
                'revenue_vendor' => 0,
                'cogs_internal' => 0,
                'cogs_vendor' => 0,
                'overhead_cogs' => 0,
                'overhead_opex' => 0,
                'tax' => 0,
            ];

            $sales = (int) ($order->sales_amount ?? 0);
            $row = $orderCostByOrder->get($order->id);
            $vendorCost = (int) ($row->vendor_cost ?? 0);
            $internalCost = (int) ($row->internal_cost ?? 0);
            $totalCost = $vendorCost + $internalCost;

            // Allocate revenue by cost share for mixed orders.
            if ($totalCost > 0) {
                $vendorShare = $vendorCost / $totalCost;
                $vendorRevenue = (int) round($sales * $vendorShare);
                $internalRevenue = $sales - $vendorRevenue;
            } else {
                // No cost detail, assume internal.
                $vendorRevenue = 0;
                $internalRevenue = $sales;
            }

            $monthsIndex[$period]['revenue_vendor'] += $vendorRevenue;
            $monthsIndex[$period]['revenue_internal'] += $internalRevenue;

            $monthsIndex[$period]['cogs_vendor'] += $vendorCost;
            $monthsIndex[$period]['cogs_internal'] += $internalCost;
        }

        // Overhead by month, split by expense_type.
        $overheadRows = Overhead::query()
            ->whereBetween('date', [$startDate, $endDate])
            ->selectRaw("$monthExprDate as period, expense_type, SUM(amount) as total")
            ->groupByRaw("$monthExprDate, expense_type")
            ->get();

        foreach ($overheadRows as $r) {
            $period = $r->period;
            $monthsIndex[$period] = $monthsIndex[$period] ?? [
                'period' => $period,
                'revenue_internal' => 0,
                'revenue_vendor' => 0,
                'cogs_internal' => 0,
                'cogs_vendor' => 0,
                'overhead_cogs' => 0,
                'overhead_opex' => 0,
                'tax' => 0,
            ];

            if ($r->expense_type === 'cogs') {
                $monthsIndex[$period]['overhead_cogs'] += (int) $r->total;
            } else {
                $monthsIndex[$period]['overhead_opex'] += (int) $r->total;
            }
        }

        ksort($monthsIndex);

        // Compute derived lines per month.
        $months = [];
        foreach ($monthsIndex as $m) {
            $totalRevenue = $m['revenue_internal'] + $m['revenue_vendor'];
            $totalCogs = $m['cogs_internal'] + $m['cogs_vendor'] + $m['overhead_cogs'];
            $grossProfit = $totalRevenue - $totalCogs;
            $operatingProfit = $grossProfit - $m['overhead_opex'];
            $profitBeforeTax = $operatingProfit; // per spec
            $netProfit = $profitBeforeTax - $m['tax'];
            $marginPercent = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 2) : 0;

            $months[] = [
                ...$m,
                'total_revenue' => $totalRevenue,
                'total_cogs' => $totalCogs,
                'gross_profit' => $grossProfit,
                'operating_profit' => $operatingProfit,
                'other_income' => 0,
                'profit_before_tax' => $profitBeforeTax,
                'net_profit' => $netProfit,
                'margin_percent' => $marginPercent,
            ];
        }

        return $months;
    }

    private function resolveDateRange(Request $request): array
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if (! $startDate || ! $endDate) {
            $startDate = now()->startOfMonth()->toDateString();
            $endDate = now()->endOfMonth()->toDateString();
        }

        return [$startDate, $endDate];
    }

    private function computeTotals(array $months): array
    {
        $keys = [
            'revenue_internal',
            'revenue_vendor',
            'total_revenue',
            'cogs_internal',
            'cogs_vendor',
            'overhead_cogs',
            'total_cogs',
            'gross_profit',
            'overhead_opex',
            'operating_profit',
            'other_income',
            'profit_before_tax',
            'tax',
            'net_profit',
        ];

        $totals = [];
        foreach ($keys as $key) {
            $totals[$key] = array_reduce($months, fn ($carry, $row) => $carry + ((int) ($row[$key] ?? 0)), 0);
        }

        $totals['margin_percent'] = ($totals['total_revenue'] ?? 0) > 0
            ? round((($totals['net_profit'] ?? 0) / $totals['total_revenue']) * 100, 2)
            : 0;

        return $totals;
    }
}

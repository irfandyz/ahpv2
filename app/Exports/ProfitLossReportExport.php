<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProfitLossReportExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private array $months,
        private array $totals,
        private string $startDate,
        private string $endDate,
    ) {}

    public function headings(): array
    {
        return [
            'Period',
            'Revenue AHP',
            'Revenue Vendor',
            'Total Revenue',
            'COGS AHP',
            'COGS Vendor',
            'Overhead COGS',
            'Total COGS',
            'Gross Profit',
            'Overhead',
            'Operating Profit',
            'Other Income',
            'Profit Before Tax',
            'Tax',
            'Net Profit',
            'Margin (%)',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $rows[] = ["Profit & Loss Period {$this->startDate} to {$this->endDate}"];
        $rows[] = [];

        foreach ($this->months as $m) {
            $rows[] = [
                $this->formatPeriod($m['period']),
                $m['revenue_internal'],
                $m['revenue_vendor'],
                $m['total_revenue'],
                $m['cogs_internal'],
                $m['cogs_vendor'],
                $m['overhead_cogs'],
                $m['total_cogs'],
                $m['gross_profit'],
                $m['overhead_opex'],
                $m['operating_profit'],
                $m['other_income'],
                $m['profit_before_tax'],
                $m['tax'],
                $m['net_profit'],
                $m['margin_percent'] ?? 0,
            ];
        }

        $rows[] = [];
        $rows[] = [
            'TOTAL',
            $this->totals['revenue_internal'] ?? 0,
            $this->totals['revenue_vendor'] ?? 0,
            $this->totals['total_revenue'] ?? 0,
            $this->totals['cogs_internal'] ?? 0,
            $this->totals['cogs_vendor'] ?? 0,
            $this->totals['overhead_cogs'] ?? 0,
            $this->totals['total_cogs'] ?? 0,
            $this->totals['gross_profit'] ?? 0,
            $this->totals['overhead_opex'] ?? 0,
            $this->totals['operating_profit'] ?? 0,
            $this->totals['other_income'] ?? 0,
            $this->totals['profit_before_tax'] ?? 0,
            $this->totals['tax'] ?? 0,
            $this->totals['net_profit'] ?? 0,
            $this->totals['margin_percent'] ?? 0,
        ];

        return $rows;
    }

    public function title(): string
    {
        return 'Profit & Loss';
    }

    private function formatPeriod(string $period): string
    {
        return strtolower(Carbon::createFromFormat('Y-m', $period)->locale('id')->translatedFormat('F Y'));
    }
}

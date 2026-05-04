<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profit & Loss Report</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111827; }
        h1 { margin: 0 0 2px 0; font-size: 14px; }
        p { margin: 0 0 8px 0; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #d1d5db; padding: 3px 4px; line-height: 1.2; }
        th { background: #f3f4f6; text-align: center; font-weight: 700; word-break: break-word; }
        td { text-align: right; word-break: break-word; }
        td:first-child { text-align: left; font-weight: 600; width: 9%; }
        tfoot td { background: #111827; color: #fff; font-weight: 700; }
    </style>
</head>
<body>
    <h1>Profit & Loss Report</h1>
    <p>Period: {{ $startDate }} to {{ $endDate }}</p>

    <table>
        <thead>
            <tr>
                <th>Period</th>
                <th>Revenue AHP</th>
                <th>Revenue Vendor</th>
                <th>Total Revenue</th>
                <th>COGS AHP</th>
                <th>COGS Vendor</th>
                <th>Overhead COGS</th>
                <th>Total COGS</th>
                <th>Gross Profit</th>
                <th>Overhead</th>
                <th>Operating Profit</th>
                <th>Tax</th>
                <th>Net Profit</th>
                <th>Margin (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($months as $row)
                <tr>
                    <td>{{ \Illuminate\Support\Str::lower(\Carbon\Carbon::createFromFormat('Y-m', $row['period'])->locale('id')->translatedFormat('F Y')) }}</td>
                    <td>{{ number_format($row['revenue_internal']) }}</td>
                    <td>{{ number_format($row['revenue_vendor']) }}</td>
                    <td>{{ number_format($row['total_revenue']) }}</td>
                    <td>{{ number_format($row['cogs_internal']) }}</td>
                    <td>{{ number_format($row['cogs_vendor']) }}</td>
                    <td>{{ number_format($row['overhead_cogs']) }}</td>
                    <td>{{ number_format($row['total_cogs']) }}</td>
                    <td>{{ number_format($row['gross_profit']) }}</td>
                    <td>{{ number_format($row['overhead_opex']) }}</td>
                    <td>{{ number_format($row['operating_profit']) }}</td>
                    <td>{{ number_format($row['tax']) }}</td>
                    <td>{{ number_format($row['net_profit']) }}</td>
                    <td>{{ number_format($row['margin_percent'] ?? 0, 2) }}%</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>TOTAL</td>
                <td>{{ number_format($totals['revenue_internal'] ?? 0) }}</td>
                <td>{{ number_format($totals['revenue_vendor'] ?? 0) }}</td>
                <td>{{ number_format($totals['total_revenue'] ?? 0) }}</td>
                <td>{{ number_format($totals['cogs_internal'] ?? 0) }}</td>
                <td>{{ number_format($totals['cogs_vendor'] ?? 0) }}</td>
                <td>{{ number_format($totals['overhead_cogs'] ?? 0) }}</td>
                <td>{{ number_format($totals['total_cogs'] ?? 0) }}</td>
                <td>{{ number_format($totals['gross_profit'] ?? 0) }}</td>
                <td>{{ number_format($totals['overhead_opex'] ?? 0) }}</td>
                <td>{{ number_format($totals['operating_profit'] ?? 0) }}</td>
                <td>{{ number_format($totals['tax'] ?? 0) }}</td>
                <td>{{ number_format($totals['net_profit'] ?? 0) }}</td>
                <td>{{ number_format($totals['margin_percent'] ?? 0, 2) }}%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>


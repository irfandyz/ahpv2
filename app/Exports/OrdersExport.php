<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * @var \Illuminate\Database\Eloquent\Builder<\App\Models\Order>
     */
    protected Builder $query;

    protected int $rowNumber = 0;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Order>
     */
    public function collection()
    {
        return $this->query->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Order Number',
            'Status',
            'Description',
            'Customer',
            'Consignee',
            'Industry Sector',
            'Industry Sector Notes',
            'Route Type',
            'Route Notes',
            'Load',
            'Load Notes',
            'ETD EST',
            'ETD ACT (ETA Pool)',
            'ETA EST (SLA)',
            'ETA ACT',
            'Origin',
            'Destination',
            'Schedule Description',
            'Total Cost',
            'Sales Amount',
            'Margin',
            'Margin Percentage',
        ];
    }

    /**
     * @param \App\Models\Order $order
     */
    public function map($order): array
    {
        $this->rowNumber++;

        $totalCost = $order->orderCosts->sum(function ($orderCost) {
            return $orderCost->orderCostDetails->sum('amount') ?? 0;
        });

        $salesAmount = $order->sales_amount ?? 0;
        $margin = $salesAmount - $totalCost;
        $marginPercentage = $salesAmount > 0
            ? round(($margin / $salesAmount) * 100, 2)
            : 0;

        return [
            $this->rowNumber,
            $order->order_number,
            $order->status,
            $order->description,
            optional($order->customer)->name,
            optional($order->consignee)->company,
            optional($order->industrySector)->name,
            $order->industry_sector_notes,
            $order->route_type,
            $order->route_notes,
            $order->load,
            $order->load_notes,
            optional($order->orderSchedule?->etd_est)->format('Y-m-d H:i:s'),
            optional($order->orderSchedule?->etd_act)->format('Y-m-d H:i:s'),
            optional($order->orderSchedule?->eta_est)->format('Y-m-d H:i:s'),
            optional($order->orderSchedule?->eta_act)->format('Y-m-d H:i:s'),
            $order->orderSchedule?->origin,
            $order->orderSchedule?->destination,
            $order->orderSchedule?->description,
            $totalCost,
            $salesAmount,
            $margin,
            $marginPercentage,
        ];
    }
}


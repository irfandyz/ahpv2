<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { DollarSign, FileSpreadsheet, FileText, TrendingUp } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface MonthRow {
    period: string;
    revenue_internal: number;
    revenue_vendor: number;
    total_revenue: number;
    cogs_internal: number;
    cogs_vendor: number;
    overhead_cogs: number;
    total_cogs: number;
    gross_profit: number;
    overhead_opex: number;
    operating_profit: number;
    other_income: number;
    profit_before_tax: number;
    tax: number;
    net_profit: number;
    margin_percent: number;
}

interface Props {
    filters: { start_date: string; end_date: string };
    months: MonthRow[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Reports', href: '/reports/profit-loss' },
    { title: 'Profit & Loss', href: '/reports/profit-loss' },
];

const startDate = ref(props.filters.start_date);
const endDate = ref(props.filters.end_date);

const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);
const formatPercent = (value: number) => `${Number.isFinite(value) ? value.toFixed(2) : '0.00'}%`;
const formatPeriod = (period: string) =>
    new Date(`${period}-01`).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
    });

const applyFilter = () => {
    router.get(
        route('reports.profit-loss'),
        { start_date: startDate.value, end_date: endDate.value },
        { preserveState: true, replace: true },
    );
};

const exportExcel = () => {
    const url = route('reports.profit-loss.export-excel', {
        start_date: startDate.value,
        end_date: endDate.value,
    });
    window.open(url, '_blank');
};

const exportPdf = () => {
    const url = route('reports.profit-loss.export-pdf', {
        start_date: startDate.value,
        end_date: endDate.value,
    });
    window.open(url, '_blank');
};

const totals = computed(() => {
    const sum = (key: keyof MonthRow) => props.months.reduce((acc, row) => acc + (row[key] as number), 0);
    return {
        revenue_internal: sum('revenue_internal'),
        revenue_vendor: sum('revenue_vendor'),
        total_revenue: sum('total_revenue'),
        cogs_internal: sum('cogs_internal'),
        cogs_vendor: sum('cogs_vendor'),
        overhead_cogs: sum('overhead_cogs'),
        total_cogs: sum('total_cogs'),
        gross_profit: sum('gross_profit'),
        overhead_opex: sum('overhead_opex'),
        operating_profit: sum('operating_profit'),
        other_income: sum('other_income'),
        profit_before_tax: sum('profit_before_tax'),
        tax: sum('tax'),
        net_profit: sum('net_profit'),
        margin_percent: sum('total_revenue') > 0 ? (sum('net_profit') / sum('total_revenue')) * 100 : 0,
    };
});
</script>

<template>
    <Head title="Profit & Loss Report" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="flex items-center gap-5 text-white min-w-0">
                        <div class="h-14 w-14 rounded-2xl bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg shrink-0">
                            <TrendingUp class="h-7 w-7 text-white" />
                        </div>
                        <div class="min-w-0">
                            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Laporan Laba Rugi</h1>
                            <p class="mt-1 text-sm text-blue-200">Periode berbasis created_at orders, overhead berbasis date</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button variant="outline" class="bg-white/10 border-white/20 text-white hover:bg-white/20 hover:text-white" @click="exportExcel">
                            <FileSpreadsheet class="h-4 w-4 mr-2" />
                            Export Excel (CSV)
                        </Button>
                        <Button variant="outline" class="bg-white/10 border-white/20 text-white hover:bg-white/20 hover:text-white" @click="exportPdf">
                            <FileText class="h-4 w-4 mr-2" />
                            Export PDF
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center gap-2 text-slate-900">
                        <DollarSign class="h-5 w-5 text-indigo-600" />
                        Filter Period
                    </CardTitle>
                    <CardDescription class="text-slate-600">Pilih range tanggal untuk agregasi per bulan.</CardDescription>
                </CardHeader>
                <CardContent class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <Input v-model="startDate" type="date" class="w-full md:col-span-5" />
                    <Input v-model="endDate" type="date" class="w-full md:col-span-5" />
                    <Button @click="applyFilter" class="w-full md:col-span-2 md:h-10 md:px-3">Apply</Button>
                </CardContent>
            </Card>

            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                    <CardTitle>Profit & Loss (Monthly)</CardTitle>
                    <CardDescription>Di bawah ini per bulan + grand total.</CardDescription>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100 border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Period</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Revenue AHP</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Revenue Vendor</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Total Revenue</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">COGS AHP</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">COGS Vendor</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Overhead COGS</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Total COGS</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Gross Profit</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Overhead</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Operating Profit</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Tax</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Net Profit</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700">Margin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <tr v-for="row in months" :key="row.period">
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ formatPeriod(row.period) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.revenue_internal) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.revenue_vendor) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(row.total_revenue) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.cogs_internal) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.cogs_vendor) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.overhead_cogs) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(row.total_cogs) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(row.gross_profit) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.overhead_opex) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(row.operating_profit) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(row.tax) }}</td>
                                    <td class="px-4 py-3 text-right font-bold">{{ formatCurrency(row.net_profit) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatPercent(row.margin_percent) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-slate-900 text-white">
                                <tr>
                                    <td class="px-4 py-3 font-semibold">TOTAL</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.revenue_internal) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.revenue_vendor) }}</td>
                                    <td class="px-4 py-3 text-right font-bold">{{ formatCurrency(totals.total_revenue) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.cogs_internal) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.cogs_vendor) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.overhead_cogs) }}</td>
                                    <td class="px-4 py-3 text-right font-bold">{{ formatCurrency(totals.total_cogs) }}</td>
                                    <td class="px-4 py-3 text-right font-bold">{{ formatCurrency(totals.gross_profit) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.overhead_opex) }}</td>
                                    <td class="px-4 py-3 text-right font-bold">{{ formatCurrency(totals.operating_profit) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(totals.tax) }}</td>
                                    <td class="px-4 py-3 text-right font-extrabold">{{ formatCurrency(totals.net_profit) }}</td>
                                    <td class="px-4 py-3 text-right font-extrabold">{{ formatPercent(totals.margin_percent) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>


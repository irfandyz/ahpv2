<script setup lang="ts">
import { ref, computed, onMounted, nextTick, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import {
    DollarSign,
    TrendingUp,
    AlertCircle,
    ShoppingCart,
    Clock,
    CheckCircle,
    XCircle,
    ArrowUpRight,
    ArrowDownRight,
    Eye,
    RefreshCw,
    Receipt,
    HandCoins,
    PiggyBank,
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';
import Chart from 'chart.js/auto';

interface KPI {
    total_sales: number;
    sales_change: number;
    total_profit: number;
    profit_change: number;
    profit_margin: number;
    average_order_value: number;
    total_orders: number;
    orders_change: number;
}

interface Props {
    period?: string;
    dateRange?: {
        start: string;
        end: string;
    };
    kpi?: KPI;
    orderStatusDistribution?: Record<string, number>;
    salesTrend?: Array<{
        period: string;
        sales: number;
        orders: number;
    }>;
    revenueCostAnalysis?: Record<string, {
        sales: number;
        cost: number;
        profit: number;
    }>;
    topCustomers?: Array<{
        id: number;
        name: string;
        total_sales: number;
        order_count: number;
    }>;
    topVendors?: Array<{
        id: number;
        name: string;
        order_count: number;
        total_cost: number;
    }>;
    quickStats?: {
        active_orders: number;
        delivered_orders: number;
        pending_orders: number;
        cancelled_orders: number;
    };
    recentOrders?: Array<{
        id: number;
        order_number: string;
        status: string;
        sales_amount: number;
        created_at: string;
        customer: { name: string };
    }>;
    alerts?: {
        stuck_orders: number;
        low_margin_orders: number;
    };
    finance?: {
        ar: {
            total_invoices: number;
            total_billed: number;
            total_paid: number;
            total_outstanding: number;
            overdue_count: number;
            aging: Record<string, { count: number; amount: number }>;
        };
        ap: {
            total_vocs: number;
            total_cost: number;
            total_paid: number;
            total_outstanding: number;
            aging: Record<string, { count: number; amount: number }>;
        };
        overhead: {
            total_amount: number;
            by_category: Array<{ id: number; name: string; color: string; total: number; total_transactions: number }>;
        };
        cash_movement: Array<{ period: string; cash_in: number; cash_out_voc: number; overhead: number }>;
        recent_invoices: Array<{
            id: number;
            invoice_number: string;
            date: string;
            status: string;
            customer: { name: string } | null;
            total_amount: number;
            paid_amount: number;
            remaining_amount: number;
        }>;
        recent_credits: Array<{
            id: number;
            invoice_number: string;
            created_at: string;
            status: string;
            total_cost: number;
            total_paid: number;
            remaining_amount: number;
            vendor: { name: string } | null;
        }>;
    };
    error?: string;
}

const props = withDefaults(defineProps<Props>(), {
    period: 'this_month',
    kpi: () => ({
        total_sales: 0,
        sales_change: 0,
        total_profit: 0,
        profit_change: 0,
        profit_margin: 0,
        average_order_value: 0,
        total_orders: 0,
        orders_change: 0,
    }),
    orderStatusDistribution: () => ({}),
    salesTrend: () => [],
    revenueCostAnalysis: () => ({}),
    topCustomers: () => [],
    topVendors: () => [],
    quickStats: () => ({
        active_orders: 0,
        delivered_orders: 0,
        pending_orders: 0,
        cancelled_orders: 0,
    }),
    recentOrders: () => [],
    alerts: () => ({
        stuck_orders: 0,
        low_margin_orders: 0,
    }),
    finance: () => ({
        ar: {
            total_invoices: 0,
            total_billed: 0,
            total_paid: 0,
            total_outstanding: 0,
            overdue_count: 0,
            aging: {
                '0_7': { count: 0, amount: 0 },
                '8_30': { count: 0, amount: 0 },
                '31_60': { count: 0, amount: 0 },
                gt_60: { count: 0, amount: 0 },
            },
        },
        ap: {
            total_vocs: 0,
            total_cost: 0,
            total_paid: 0,
            total_outstanding: 0,
            aging: {
                '0_7': { count: 0, amount: 0 },
                '8_30': { count: 0, amount: 0 },
                '31_60': { count: 0, amount: 0 },
                gt_60: { count: 0, amount: 0 },
            },
        },
        overhead: { total_amount: 0, by_category: [] },
        cash_movement: [],
        recent_invoices: [],
        recent_credits: [],
    }),
});

const { canManageOrders } = useRole();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const selectedPeriod = ref(props.period);
const isLoading = ref(false);

// Chart refs
const statusChartRef = ref<HTMLCanvasElement>();
const salesTrendChartRef = ref<HTMLCanvasElement>();
const revenueCostChartRef = ref<HTMLCanvasElement>();
const topCustomersChartRef = ref<HTMLCanvasElement>();
const topVendorsChartRef = ref<HTMLCanvasElement>();
const cashMovementChartRef = ref<HTMLCanvasElement>();

let statusChart: Chart | null = null;
let salesTrendChart: Chart | null = null;
let revenueCostChart: Chart | null = null;
let topCustomersChart: Chart | null = null;
let topVendorsChart: Chart | null = null;
let cashMovementChart: Chart | null = null;

const periodOptions = [
    { value: 'today', label: 'Today' },
    { value: 'this_week', label: 'This Week' },
    { value: 'last_week', label: 'Last Week' },
    { value: 'this_month', label: 'This Month' },
    { value: 'last_month', label: 'Last Month' },
    { value: 'this_year', label: 'This Year' },
    { value: 'last_year', label: 'Last Year' },
    { value: 'last_6_months', label: 'Last 6 Months' },
    { value: 'last_12_months', label: 'Last 12 Months' },
    { value: 'all_time', label: 'All Time' },
];

const formatCurrency = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const formatNumber = (num: number): string => {
    return new Intl.NumberFormat('id-ID').format(num);
};

const formatMonthPeriod = (period: string): string => {
    const [year, month] = period.split('-');
    return new Date(parseInt(year), parseInt(month) - 1).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
    });
};

/** Label sumbu chart / ringkasan: Y-m (bulanan) atau Y-m-d (harian) dari backend */
const formatTrendPeriodLabel = (period: string): string => {
    const parts = period.split('-').filter(Boolean);
    if (parts.length === 3) {
        const y = parseInt(parts[0], 10);
        const m = parseInt(parts[1], 10) - 1;
        const d = parseInt(parts[2], 10);
        return new Date(y, m, d).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });
    }
    if (parts.length === 2) {
        return formatMonthPeriod(period);
    }
    return period;
};

const getStatusColor = (status: string): string => {
    const colors: Record<string, string> = {
        delivery_order: 'bg-blue-50 text-blue-800 border-blue-200',
        pick_up: 'bg-purple-50 text-purple-800 border-purple-200',
        on_going: 'bg-yellow-50 text-yellow-800 border-yellow-200',
        delivered: 'bg-green-100 text-green-800 border-green-300',
        cancelled: 'bg-gray-50 text-gray-800 border-gray-200',
    };
    return colors[status] || 'bg-gray-50 text-gray-800 border-gray-200';
};

const getStatusLabel = (status: string): string => {
    const labels: Record<string, string> = {
        delivery_order: 'Delivery Order',
        pick_up: 'Pick Up',
        on_going: 'On Going',
        delivered: 'Delivered',
        cancelled: 'Cancelled',
    };
    return labels[status] || status;
};

const handlePeriodChange = (value: string | Event) => {
    const periodValue = typeof value === 'string' ? value : (value.target as HTMLSelectElement).value;
    selectedPeriod.value = periodValue;
    isLoading.value = true;
    router.get(route('dashboard'), { period: periodValue }, {
        preserveScroll: true,
        onFinish: () => {
            isLoading.value = false;
            nextTick(() => {
                createCharts();
            });
        },
    });
};

const refreshData = () => {
    isLoading.value = true;
    router.reload({
        onFinish: () => {
            isLoading.value = false;
            nextTick(() => {
                createCharts();
            });
        },
    });
};

const createCharts = () => {
    // Order Status Distribution Chart
    if (statusChartRef.value && Object.keys(props.orderStatusDistribution).length > 0) {
        const ctx = statusChartRef.value.getContext('2d');
        if (ctx) {
            if (statusChart) statusChart.destroy();

            const labels = Object.keys(props.orderStatusDistribution).map(getStatusLabel);
            const data = Object.values(props.orderStatusDistribution);
            const colors = ['#3B82F6', '#8B5CF6', '#EAB308', '#10B981', '#6B7280'];

            statusChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data,
                        backgroundColor: colors,
                        borderWidth: 3,
                        borderColor: '#ffffff',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a: number, b: number) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return `${label}: ${value} (${percentage}%)`;
                                },
                            },
                        },
                    },
                },
            });
        }
    }

    // Sales Trend Chart
    if (salesTrendChartRef.value && props.salesTrend.length > 0) {
        const ctx = salesTrendChartRef.value.getContext('2d');
        if (ctx) {
            if (salesTrendChart) salesTrendChart.destroy();

            const labels = props.salesTrend.map((item) => formatTrendPeriodLabel(item.period));
            const salesData = props.salesTrend.map(item => item.sales);
            const ordersData = props.salesTrend.map(item => item.orders);

            salesTrendChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Sales Amount',
                            data: salesData,
                            borderColor: '#10B981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Order Count',
                            data: ordersData,
                            borderColor: '#3B82F6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: false,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatCurrency(value as number);
                                },
                            },
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true,
                            grid: {
                                drawOnChartArea: false,
                            },
                        },
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    if (context.datasetIndex === 0) {
                                        return `Sales: ${formatCurrency(context.parsed.y)}`;
                                    }
                                    return `Orders: ${context.parsed.y}`;
                                },
                            },
                        },
                    },
                },
            });
        }
    }

    // Revenue vs Cost Analysis Chart
    if (revenueCostChartRef.value && Object.keys(props.revenueCostAnalysis).length > 0) {
        const ctx = revenueCostChartRef.value.getContext('2d');
        if (ctx) {
            if (revenueCostChart) revenueCostChart.destroy();

            const sortedData = Object.entries(props.revenueCostAnalysis).sort(([a], [b]) => a.localeCompare(b));
            const labels = sortedData.map(([key]) => formatTrendPeriodLabel(key));
            const salesData = sortedData.map(([, data]) => data.sales || 0);
            const costData = sortedData.map(([, data]) => data.cost || 0);
            const profitData = sortedData.map(([, data]) => data.profit || 0);

            revenueCostChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Sales',
                            data: salesData,
                            backgroundColor: '#3B82F6',
                            order: 3,
                        },
                        {
                            label: 'Cost',
                            data: costData,
                            backgroundColor: '#EF4444',
                            order: 2,
                        },
                        {
                            label: 'Profit',
                            data: profitData,
                            backgroundColor: '#10B981',
                            order: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            stacked: false,
                            ticks: {
                                callback: function(value) {
                                    return formatCurrency(value as number);
                                },
                            },
                        },
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.dataset.label}: ${formatCurrency(context.parsed.y)}`;
                                },
                            },
                        },
                    },
                },
            });
        }
    }

    // Top Customers Chart
    if (topCustomersChartRef.value && props.topCustomers.length > 0) {
        const ctx = topCustomersChartRef.value.getContext('2d');
        if (ctx) {
            if (topCustomersChart) topCustomersChart.destroy();

            const labels = props.topCustomers.map(c => c.name);
            const data = props.topCustomers.map(c => c.total_sales);

            topCustomersChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Total Sales',
                        data,
                        backgroundColor: '#3B82F6',
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatCurrency(value as number);
                                },
                            },
                        },
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `Sales: ${formatCurrency(context.parsed.x)}`;
                                },
                            },
                        },
                    },
                },
            });
        }
    }

    // Top Vendors Chart
    if (topVendorsChartRef.value && props.topVendors.length > 0) {
        const ctx = topVendorsChartRef.value.getContext('2d');
        if (ctx) {
            if (topVendorsChart) topVendorsChart.destroy();

            const labels = props.topVendors.map(v => v.name);
            const data = props.topVendors.map(v => v.total_cost);

            topVendorsChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Total Cost',
                        data,
                        backgroundColor: '#F59E0B',
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatCurrency(value as number);
                                },
                            },
                        },
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `Cost: ${formatCurrency(context.parsed.x)}`;
                                },
                            },
                        },
                    },
                },
            });
        }
    }

    // Cash Movement Chart
    if (cashMovementChartRef.value && props.finance.cash_movement.length > 0) {
        const ctx = cashMovementChartRef.value.getContext('2d');
        if (ctx) {
            if (cashMovementChart) cashMovementChart.destroy();

            const labels = props.finance.cash_movement.map((item) => {
                const [year, month] = item.period.split('-');
                return new Date(parseInt(year), parseInt(month) - 1).toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
            });

            const cashIn = props.finance.cash_movement.map((i) => i.cash_in);
            const cashOutVoc = props.finance.cash_movement.map((i) => i.cash_out_voc);
            const overhead = props.finance.cash_movement.map((i) => i.overhead);

            cashMovementChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Cash In (Invoice Payments)',
                            data: cashIn,
                            borderColor: '#10B981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            tension: 0.35,
                            fill: true,
                        },
                        {
                            label: 'Cash Out (Vendor Payments)',
                            data: cashOutVoc,
                            borderColor: '#3B82F6',
                            backgroundColor: 'rgba(59, 130, 246, 0.10)',
                            tension: 0.35,
                            fill: false,
                        },
                        {
                            label: 'Overhead',
                            data: overhead,
                            borderColor: '#EF4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.10)',
                            tension: 0.35,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label}: ${formatCurrency(context.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => formatCurrency(value as number),
                            },
                        },
                    },
                },
            });
        }
    }
};

const invoiceStatusBadge = (status: string) => {
    const map: Record<string, string> = {
        pending: 'bg-yellow-50 text-yellow-800 border-yellow-200',
        partially_paid: 'bg-blue-50 text-blue-800 border-blue-200',
        paid: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    };
    return map[status] || 'bg-slate-50 text-slate-700 border-slate-200';
};

const vocStatusBadge = (status: string) => {
    const map: Record<string, string> = {
        unpaid: 'bg-red-50 text-red-800 border-red-200',
        pending_approval: 'bg-yellow-50 text-yellow-800 border-yellow-200',
        partially_paid: 'bg-blue-50 text-blue-800 border-blue-200',
        paid: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    };
    return map[status] || 'bg-slate-50 text-slate-700 border-slate-200';
};

const overheadGrandTotal = computed(() => props.finance.overhead.total_amount || 0);
const overheadBreakdown = computed(() => {
    const grand = overheadGrandTotal.value;
    return props.finance.overhead.by_category.map((c) => ({
        ...c,
        percentage: grand > 0 ? (c.total / grand) * 100 : 0,
    }));
});

const orderStatusDetails = computed(() => {
    const entries = Object.entries(props.orderStatusDistribution || {});
    const total = entries.reduce((sum, [, value]) => sum + value, 0);
    return entries.map(([status, value]) => ({
        key: status,
        label: getStatusLabel(status),
        value,
        percentage: total > 0 ? (value / total) * 100 : 0,
    }));
});

const salesTrendDetails = computed(() => {
    return props.salesTrend.map((item) => ({
        period: item.period,
        label: formatTrendPeriodLabel(item.period),
        sales: item.sales,
        orders: item.orders,
    }));
});

const revenueCostDetails = computed(() => {
    return Object.entries(props.revenueCostAnalysis)
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([period, values]) => {
            const sales = values.sales || 0;
            const cost = values.cost || 0;
            const profit = values.profit || 0;
            return {
                period,
                label: formatTrendPeriodLabel(period),
                sales,
                cost,
                profit,
                margin: sales > 0 ? (profit / sales) * 100 : 0,
            };
        });
});

const cashMovementDetails = computed(() => {
    return props.finance.cash_movement.map((item) => {
        const net = item.cash_in - item.cash_out_voc - item.overhead;
        return {
            period: item.period,
            label: formatMonthPeriod(item.period),
            cash_in: item.cash_in,
            cash_out_voc: item.cash_out_voc,
            overhead: item.overhead,
            net,
        };
    });
});


onMounted(() => {
    nextTick(() => {
        createCharts();
    });
});

watch(
    () => [props.period, props.dateRange?.start, props.dateRange?.end] as const,
    () => {
        if (props.period) {
            selectedPeriod.value = props.period;
        }
        nextTick(() => createCharts());
    },
);

const goToOrders = (filter?: Record<string, string>) => {
    router.visit(route('orders.index'), {
        data: filter,
    });
};

</script>

<template>
    <Head title="Dashboard" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Period Filter & Refresh -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div class="flex items-center gap-4">
                    <select
                        v-model="selectedPeriod"
                        @change="handlePeriodChange($event)"
                        class="h-10 w-[200px] rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <option v-for="option in periodOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <Button @click="refreshData" variant="outline" size="sm" :disabled="isLoading">
                        <RefreshCw :class="['h-4 w-4 mr-2', isLoading ? 'animate-spin' : '']" />
                        Refresh
                    </Button>
                </div>
                <div class="flex gap-2">
                    <Button v-if="canManageOrders()" @click="goToOrders()" variant="outline" size="sm">
                        <ShoppingCart class="h-4 w-4 mr-2" />
                        Create Order
                    </Button>
                </div>
            </div>

            <!-- Error Message -->
            <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-4">
                <p class="text-red-800">{{ error }}</p>
            </div>

            <!-- Alert Cards (Simplified) -->
            <div v-if="(alerts.stuck_orders > 0 || alerts.low_margin_orders > 0)"
                 class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div v-if="alerts.stuck_orders > 0"
                     class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <Clock class="h-5 w-5 text-amber-600" />
                        <h3 class="font-semibold text-amber-900">Stuck Orders</h3>
                    </div>
                    <p class="text-2xl font-bold text-amber-700">{{ alerts.stuck_orders }}</p>
                    <p class="text-sm text-amber-600 mt-1">In status > 7 days</p>
                    <Button @click="goToOrders({ filter: 'stuck' })" variant="outline" size="sm" class="mt-2">
                        View Details
                    </Button>
                </div>

                <div v-if="alerts.low_margin_orders > 0"
                     class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <TrendingUp class="h-5 w-5 text-yellow-600 rotate-180" />
                        <h3 class="font-semibold text-yellow-900">Low Margin Orders</h3>
                    </div>
                    <p class="text-2xl font-bold text-yellow-700">{{ alerts.low_margin_orders }}</p>
                    <p class="text-sm text-yellow-600 mt-1">Margin < 10%</p>
                    <Button @click="goToOrders({ filter: 'low_margin' })" variant="outline" size="sm" class="mt-2">
                        View Details
                    </Button>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Total Sales -->
                <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-green-600 font-medium mb-1">Total Sales</p>
                            <p class="text-2xl font-bold text-green-900">{{ formatCurrency(kpi.total_sales) }}</p>
                        </div>
                        <DollarSign class="h-12 w-12 text-green-600 opacity-50" />
                    </div>
                    <div class="flex items-center gap-2">
                        <component :is="kpi.sales_change >= 0 ? ArrowUpRight : ArrowDownRight"
                                   :class="['h-4 w-4', kpi.sales_change >= 0 ? 'text-green-600' : 'text-red-600']" />
                        <span :class="['text-sm font-medium', kpi.sales_change >= 0 ? 'text-green-600' : 'text-red-600']">
                            {{ Math.abs(kpi.sales_change).toFixed(1) }}%
                        </span>
                        <span class="text-xs text-gray-500">vs previous period</span>
                    </div>
                </div>

                <!-- Total Profit -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-blue-600 font-medium mb-1">Total Profit</p>
                            <p class="text-2xl font-bold text-blue-900">{{ formatCurrency(kpi.total_profit) }}</p>
                            <p class="text-xs text-blue-600 mt-1">Margin: {{ kpi.profit_margin.toFixed(1) }}%</p>
                        </div>
                        <TrendingUp class="h-12 w-12 text-blue-600 opacity-50" />
                    </div>
                    <div class="flex items-center gap-2">
                        <component :is="kpi.profit_change >= 0 ? ArrowUpRight : ArrowDownRight"
                                   :class="['h-4 w-4', kpi.profit_change >= 0 ? 'text-green-600' : 'text-red-600']" />
                        <span :class="['text-sm font-medium', kpi.profit_change >= 0 ? 'text-green-600' : 'text-red-600']">
                            {{ Math.abs(kpi.profit_change).toFixed(1) }}%
                        </span>
                        <span class="text-xs text-gray-500">vs previous period</span>
                    </div>
                </div>

                <!-- Average Order Value -->
                <div class="bg-gradient-to-br from-amber-50 to-orange-50 rounded-xl border border-amber-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-amber-600 font-medium mb-1">Average Order Value</p>
                            <p class="text-2xl font-bold text-amber-900">{{ formatCurrency(kpi.average_order_value) }}</p>
                            <p class="text-xs text-amber-600 mt-1">Per order</p>
                        </div>
                        <DollarSign class="h-12 w-12 text-amber-600 opacity-50" />
                    </div>
                </div>

                <!-- Total Orders -->
                <div class="bg-gradient-to-br from-purple-50 to-violet-50 rounded-xl border border-purple-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-purple-600 font-medium mb-1">Total Orders</p>
                            <p class="text-2xl font-bold text-purple-900">{{ formatNumber(kpi.total_orders) }}</p>
                        </div>
                        <ShoppingCart class="h-12 w-12 text-purple-600 opacity-50" />
                    </div>
                    <div class="flex items-center gap-2">
                        <component :is="kpi.orders_change >= 0 ? ArrowUpRight : ArrowDownRight"
                                   :class="['h-4 w-4', kpi.orders_change >= 0 ? 'text-green-600' : 'text-red-600']" />
                        <span :class="['text-sm font-medium', kpi.orders_change >= 0 ? 'text-green-600' : 'text-red-600']">
                            {{ Math.abs(kpi.orders_change).toFixed(1) }}%
                        </span>
                        <span class="text-xs text-gray-500">vs previous period</span>
                    </div>
                </div>
            </div>

            <!-- Finance KPI Row -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white/80 backdrop-blur-sm rounded-xl border border-slate-200/60 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">AR Outstanding</p>
                            <p class="text-2xl font-bold text-slate-900">{{ formatCurrency(finance.ar.total_outstanding) }}</p>
                        </div>
                        <Receipt class="h-10 w-10 text-indigo-600 opacity-60" />
                    </div>
                    <p class="text-xs text-slate-500">Overdue: {{ finance.ar.overdue_count }} invoices</p>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-xl border border-slate-200/60 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">AP Outstanding</p>
                            <p class="text-2xl font-bold text-slate-900">{{ formatCurrency(finance.ap.total_outstanding) }}</p>
                        </div>
                        <HandCoins class="h-10 w-10 text-amber-600 opacity-60" />
                    </div>
                    <p class="text-xs text-slate-500">{{ finance.ap.total_vocs }} credits in period</p>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-xl border border-slate-200/60 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Overhead</p>
                            <p class="text-2xl font-bold text-slate-900">{{ formatCurrency(finance.overhead.total_amount) }}</p>
                        </div>
                        <PiggyBank class="h-10 w-10 text-rose-600 opacity-60" />
                    </div>
                    <p class="text-xs text-slate-500">Top categories shown below</p>
                </div>
            </div>

            <!-- AR/AP Snapshot + Cash Movement -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Cash Movement</h3>
                    <div class="h-80">
                        <canvas ref="cashMovementChartRef"></canvas>
                    </div>
                    <div v-if="cashMovementDetails.length > 0" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-2">
                        <div
                            v-for="item in cashMovementDetails"
                            :key="item.period"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs"
                        >
                            <p class="font-semibold text-slate-800">{{ item.label }}</p>
                            <div class="mt-1 space-y-0.5">
                                <p class="text-emerald-700">Cash In: {{ formatCurrency(item.cash_in) }}</p>
                                <p class="text-blue-700">Cash Out Vendor: {{ formatCurrency(item.cash_out_voc) }}</p>
                                <p class="text-rose-700">Overhead: {{ formatCurrency(item.overhead) }}</p>
                                <p class="font-semibold" :class="item.net >= 0 ? 'text-emerald-700' : 'text-red-700'">Net: {{ formatCurrency(item.net) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-6">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 mb-3">AR Aging (Invoices)</h3>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between"><span class="text-slate-600">0–7</span><span class="font-semibold">{{ formatCurrency(finance.ar.aging['0_7']?.amount || 0) }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">8–30</span><span class="font-semibold">{{ formatCurrency(finance.ar.aging['8_30']?.amount || 0) }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">31–60</span><span class="font-semibold">{{ formatCurrency(finance.ar.aging['31_60']?.amount || 0) }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">>60</span><span class="font-semibold">{{ formatCurrency(finance.ar.aging['gt_60']?.amount || 0) }}</span></div>
                        </div>
                    </div>
                    <div class="border-t pt-5">
                        <h3 class="text-base font-semibold text-gray-900 mb-3">AP Aging (Credits)</h3>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between"><span class="text-slate-600">0–7</span><span class="font-semibold">{{ formatCurrency(finance.ap.aging['0_7']?.amount || 0) }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">8–30</span><span class="font-semibold">{{ formatCurrency(finance.ap.aging['8_30']?.amount || 0) }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">31–60</span><span class="font-semibold">{{ formatCurrency(finance.ap.aging['31_60']?.amount || 0) }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">>60</span><span class="font-semibold">{{ formatCurrency(finance.ap.aging['gt_60']?.amount || 0) }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Overhead insights -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Overhead Insights (Top Categories)</h3>
                <div v-if="overheadBreakdown.length === 0" class="text-sm text-gray-500">No overhead data in this period.</div>
                <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    <div
                        v-for="c in overheadBreakdown"
                        :key="c.id"
                        class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: c.color || '#94A3B8' }"></span>
                                <p class="text-sm font-medium text-slate-800 truncate">{{ c.name }}</p>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Data: {{ c.total_transactions }} · {{ c.percentage.toFixed(1) }}%</p>
                        </div>
                        <p class="text-sm font-semibold text-slate-900">{{ formatCurrency(c.total) }}</p>
                    </div>
                </div>
            </div>

            <!-- Recent Invoices & Credits -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Recent Invoices</h3>
                        <Button @click="router.visit(route('invoices.index'))" variant="outline" size="sm">View All</Button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-3 px-3 font-medium text-gray-700">Invoice</th>
                                    <th class="text-left py-3 px-3 font-medium text-gray-700">Customer</th>
                                    <th class="text-left py-3 px-3 font-medium text-gray-700">Status</th>
                                    <th class="text-right py-3 px-3 font-medium text-gray-700">Remaining</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="inv in finance.recent_invoices" :key="inv.id" class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-3 font-medium text-gray-900">
                                        <button class="text-left hover:underline" @click="router.visit(route('invoices.show', inv.id))">
                                            {{ inv.invoice_number }}
                                        </button>
                                    </td>
                                    <td class="py-3 px-3 text-gray-700">{{ inv.customer?.name || '-' }}</td>
                                    <td class="py-3 px-3">
                                        <Badge :class="invoiceStatusBadge(inv.status)" class="border">
                                            {{ inv.status }}
                                        </Badge>
                                    </td>
                                    <td class="py-3 px-3 text-right font-semibold text-gray-900">{{ formatCurrency(inv.remaining_amount) }}</td>
                                </tr>
                                <tr v-if="finance.recent_invoices.length === 0">
                                    <td colspan="4" class="py-8 text-center text-gray-500">No invoices found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Recent Credits</h3>
                        <Button @click="router.visit(route('vendor-order-credits.index'))" variant="outline" size="sm">View All</Button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-3 px-3 font-medium text-gray-700">Credit</th>
                                    <th class="text-left py-3 px-3 font-medium text-gray-700">Vendor</th>
                                    <th class="text-left py-3 px-3 font-medium text-gray-700">Status</th>
                                    <th class="text-right py-3 px-3 font-medium text-gray-700">Remaining</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in finance.recent_credits" :key="c.id" class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-3 font-medium text-gray-900">
                                        <button class="text-left hover:underline" @click="router.visit(route('vendor-order-credits.show', c.id))">
                                            {{ c.invoice_number }}
                                        </button>
                                    </td>
                                    <td class="py-3 px-3 text-gray-700">{{ c.vendor?.name || '-' }}</td>
                                    <td class="py-3 px-3">
                                        <Badge :class="vocStatusBadge(c.status)" class="border">
                                            {{ c.status }}
                                        </Badge>
                                    </td>
                                    <td class="py-3 px-3 text-right font-semibold text-gray-900">{{ formatCurrency(c.remaining_amount) }}</td>
                                </tr>
                                <tr v-if="finance.recent_credits.length === 0">
                                    <td colspan="4" class="py-8 text-center text-gray-500">No credits found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Order Status Distribution -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Order Status Distribution</h3>
                    <div class="h-80">
                        <canvas ref="statusChartRef"></canvas>
                    </div>
                    <div v-if="orderStatusDetails.length > 0" class="mt-4 space-y-2">
                        <div
                            v-for="item in orderStatusDetails"
                            :key="item.key"
                            class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm"
                        >
                            <p class="text-slate-700">{{ item.label }}</p>
                            <p class="font-semibold text-slate-900">{{ formatNumber(item.value) }} ({{ item.percentage.toFixed(1) }}%)</p>
                        </div>
                    </div>
                </div>

                <!-- Sales Trend -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Sales Trend</h3>
                    <div class="h-80">
                        <canvas ref="salesTrendChartRef"></canvas>
                    </div>
                    <div v-if="salesTrendDetails.length > 0" class="mt-4 space-y-2">
                        <div
                            v-for="item in salesTrendDetails"
                            :key="item.period"
                            class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm"
                        >
                            <p class="text-slate-700">{{ item.label }}</p>
                            <p class="font-semibold text-slate-900">{{ formatCurrency(item.sales) }} · {{ formatNumber(item.orders) }} order</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue vs Cost Analysis (Full Width) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Revenue vs Cost Analysis</h3>
                <div class="h-96">
                    <canvas ref="revenueCostChartRef"></canvas>
                </div>
                <div v-if="revenueCostDetails.length > 0" class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                    <div
                        v-for="item in revenueCostDetails"
                        :key="item.period"
                        class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs"
                    >
                        <p class="font-semibold text-slate-800">{{ item.label }}</p>
                        <div class="mt-1 space-y-0.5">
                            <p class="text-blue-700">Revenue: {{ formatCurrency(item.sales) }}</p>
                            <p class="text-red-700">Cost: {{ formatCurrency(item.cost) }}</p>
                            <p class="text-emerald-700">Profit: {{ formatCurrency(item.profit) }}</p>
                            <p class="font-semibold text-slate-800">Margin: {{ item.margin.toFixed(1) }}%</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Performers -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Customers -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top 5 Customers by Sales</h3>
                    <div class="h-80">
                        <canvas ref="topCustomersChartRef"></canvas>
                    </div>
                    <div v-if="topCustomers.length > 0" class="mt-4 space-y-2">
                        <div v-for="(customer, index) in topCustomers" :key="customer.id"
                             class="flex items-center justify-between p-2 hover:bg-gray-50 rounded">
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-medium text-gray-500 w-6">{{ index + 1 }}.</span>
                                <span class="text-sm font-medium text-gray-900">{{ customer.name }}</span>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-gray-900">{{ formatCurrency(customer.total_sales) }}</p>
                                <p class="text-xs text-gray-500">{{ customer.order_count }} orders</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Vendors -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top 5 Vendors by Order Count</h3>
                    <div class="h-80">
                        <canvas ref="topVendorsChartRef"></canvas>
                    </div>
                    <div v-if="topVendors.length > 0" class="mt-4 space-y-2">
                        <div v-for="(vendor, index) in topVendors" :key="vendor.id"
                             class="flex items-center justify-between p-2 hover:bg-gray-50 rounded">
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-medium text-gray-500 w-6">{{ index + 1 }}.</span>
                                <span class="text-sm font-medium text-gray-900">{{ vendor.name }}</span>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-gray-900">{{ formatCurrency(vendor.total_cost) }}</p>
                                <p class="text-xs text-gray-500">{{ vendor.order_count }} orders</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg border border-gray-200 p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-yellow-100 rounded-lg">
                            <Clock class="h-6 w-6 text-yellow-600" />
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Active Orders</p>
                            <p class="text-2xl font-bold text-gray-900">{{ quickStats.active_orders }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-green-100 rounded-lg">
                            <CheckCircle class="h-6 w-6 text-green-600" />
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Delivered Orders</p>
                            <p class="text-2xl font-bold text-gray-900">{{ quickStats.delivered_orders }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-gray-100 rounded-lg">
                            <XCircle class="h-6 w-6 text-gray-600" />
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Cancelled Orders</p>
                            <p class="text-2xl font-bold text-gray-900">{{ quickStats.cancelled_orders }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-blue-100 rounded-lg">
                            <Clock class="h-6 w-6 text-blue-600" />
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Pending Orders</p>
                            <p class="text-2xl font-bold text-gray-900">{{ quickStats.pending_orders }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Recent Orders</h3>
                    <Button @click="goToOrders()" variant="outline" size="sm">
                        View All
                        <ArrowRight class="h-4 w-4 ml-2" />
                    </Button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 text-sm font-medium text-gray-700">Order Number</th>
                                <th class="text-left py-3 px-4 text-sm font-medium text-gray-700">Customer</th>
                                <th class="text-left py-3 px-4 text-sm font-medium text-gray-700">Status</th>
                                <th class="text-left py-3 px-4 text-sm font-medium text-gray-700">Sales Amount</th>
                                <th class="text-left py-3 px-4 text-sm font-medium text-gray-700">Date</th>
                                <th class="text-left py-3 px-4 text-sm font-medium text-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="order in recentOrders" :key="order.id" class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4 text-sm text-gray-900">{{ order.order_number }}</td>
                                <td class="py-3 px-4 text-sm text-gray-900">{{ order.customer?.name || 'N/A' }}</td>
                                <td class="py-3 px-4">
                                    <Badge :class="getStatusColor(order.status)">
                                        {{ getStatusLabel(order.status) }}
                                    </Badge>
                                </td>
                                <td class="py-3 px-4 text-sm font-medium text-gray-900">
                                    {{ formatCurrency(order.sales_amount || 0) }}
                                </td>
                                <td class="py-3 px-4 text-sm text-gray-600">
                                    {{ new Date(order.created_at).toLocaleDateString('id-ID') }}
                                </td>
                                <td class="py-3 px-4">
                                    <Button @click="router.visit(route('orders.show', order.id))" variant="ghost" size="sm">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="recentOrders.length === 0">
                                <td colspan="6" class="py-8 text-center text-gray-500">
                                    No recent orders found
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

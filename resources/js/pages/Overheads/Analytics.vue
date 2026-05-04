<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { DollarSign, TrendingUp, PieChart, BarChart3, CalendarRange } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';
import Chart from 'chart.js/auto';

interface TrendItem {
    period: string;
    total: number;
}

interface CategoryItem {
    id: number;
    name: string;
    color: string;
    total: number;
    total_transactions: number;
}

interface Props {
    filters: {
        start_date?: string;
        end_date?: string;
    };
    summary: {
        total_amount: number;
        total_transactions: number;
    };
    monthly_trend: TrendItem[];
    category_distribution: CategoryItem[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Overhead Management', href: '/overheads/analytics' },
    { title: 'Analytics', href: '/overheads/analytics' },
];

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');

const trendCanvas = ref<HTMLCanvasElement | null>(null);
const categoryCanvas = ref<HTMLCanvasElement | null>(null);
let trendChart: Chart | null = null;
let categoryChart: Chart | null = null;

const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);

const applyFilter = () => {
    router.get(
        route('overheads.analytics'),
        { start_date: startDate.value, end_date: endDate.value },
        { preserveState: true, replace: true }
    );
};

const clearFilter = () => {
    startDate.value = '';
    endDate.value = '';
    applyFilter();
};

const trendLabels = computed(() =>
    props.monthly_trend.map((item) => {
        const [year, month] = item.period.split('-');
        return `${month}/${year}`;
    })
);

const categoryBreakdown = computed(() => {
    const grandTotal = props.summary.total_amount || 0;

    return props.category_distribution.map((item) => {
        const percentage = grandTotal > 0 ? (item.total / grandTotal) * 100 : 0;
        return {
            ...item,
            percentage,
        };
    });
});

const renderCharts = () => {
    if (trendChart) trendChart.destroy();
    if (categoryChart) categoryChart.destroy();

    if (trendCanvas.value) {
        trendChart = new Chart(trendCanvas.value, {
            type: 'bar',
            data: {
                labels: trendLabels.value,
                datasets: [
                    {
                        label: 'Overhead',
                        data: props.monthly_trend.map((item) => item.total),
                        backgroundColor: '#6366F1',
                        borderRadius: 6,
                    },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false },
        });
    }

    if (categoryCanvas.value) {
        categoryChart = new Chart(categoryCanvas.value, {
            type: 'doughnut',
            data: {
                labels: props.category_distribution.map((item) => item.name),
                datasets: [
                    {
                        data: props.category_distribution.map((item) => item.total),
                        backgroundColor: props.category_distribution.map((item) => item.color || '#94A3B8'),
                    },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false },
        });
    }
};

onMounted(() => renderCharts());
watch(() => [props.monthly_trend, props.category_distribution], renderCharts, { deep: true });
</script>

<template>
    <Head title="Overhead Analytics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex items-center space-x-5">
                    <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                        <BarChart3 class="h-8 w-8 text-white" />
                    </div>
                    <div class="text-white">
                        <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Overhead Analytics</h1>
                        <p class="mt-2 text-lg text-blue-200">Analyze overhead spending trends and category distribution</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
                    <CardContent class="p-6 flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Total Overhead</p>
                            <p class="text-2xl font-bold text-slate-900">{{ formatCurrency(summary.total_amount) }}</p>
                        </div>
                        <DollarSign class="h-8 w-8 text-indigo-600" />
                    </CardContent>
                </Card>
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
                    <CardContent class="p-6 flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Transactions</p>
                            <p class="text-2xl font-bold text-slate-900">{{ summary.total_transactions }}</p>
                        </div>
                        <TrendingUp class="h-8 w-8 text-emerald-600" />
                    </CardContent>
                </Card>
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
                    <CardContent class="p-6 flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Categories Used</p>
                            <p class="text-2xl font-bold text-slate-900">{{ category_distribution.length }}</p>
                        </div>
                        <PieChart class="h-8 w-8 text-orange-600" />
                    </CardContent>
                </Card>
            </div>

            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <CalendarRange class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Filter Period</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <Input v-model="startDate" type="date" class="w-full md:col-span-5" />
                    <Input v-model="endDate" type="date" class="w-full md:col-span-5" />
                    <Button @click="applyFilter" class="w-full md:col-span-1 md:h-10 md:px-3">Apply</Button>
                    <Button variant="outline" @click="clearFilter" class="w-full md:col-span-1 md:h-10 md:px-3">Reset</Button>
                </CardContent>
            </Card>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                    <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                        <CardTitle>Monthly Trend</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="h-80">
                            <canvas ref="trendCanvas"></canvas>
                        </div>
                    </CardContent>
                </Card>

                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                    <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                        <CardTitle>Category Distribution</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="h-80">
                            <canvas ref="categoryCanvas"></canvas>
                        </div>
                        <div class="mt-6 space-y-2 border-t border-slate-200 pt-4">
                            <div
                                v-for="item in categoryBreakdown"
                                :key="item.id"
                                class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="inline-block h-3 w-3 rounded-full shrink-0" :style="{ backgroundColor: item.color || '#94A3B8' }"></span>
                                    <span class="text-sm font-medium text-slate-700 truncate">{{ item.name }}</span>
                                </div>
                                <div class="text-right shrink-0 ml-3">
                                    <p class="text-sm font-semibold text-slate-900">{{ formatCurrency(item.total) }}</p>
                                    <p class="text-xs text-slate-500">Data: {{ item.total_transactions }}</p>
                                    <p class="text-xs text-slate-500">{{ item.percentage.toFixed(1) }}%</p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>


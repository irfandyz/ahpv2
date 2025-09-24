<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, computed, watch } from 'vue';
import { 
    TrendingUp, 
    TrendingDown, 
    Package, 
    Truck, 
    Users, 
    MapPin, 
    DollarSign,
    Calendar,
    AlertCircle,
    CheckCircle,
    Clock,
    XCircle,
    BarChart3,
    PieChart,
    Activity,
    Target,
    ArrowUpRight,
    ArrowDownRight,
    Eye,
    EyeOff,
    Filter,
    ChevronDown,
    Loader2
} from 'lucide-vue-next';
import { router } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

// Props from controller
interface DashboardProps {
    kpis: {
        totalExpeditions: number;
        totalCancelledCharge: number;
        totalRevenue: number;
        totalCost: number;
        profitMargin: number;
        completedExpeditions: number;
        onTimeDelivery: number;
        fleetUtilization: number;
    };
    expeditionStatus: {
        pending: number;
        in_progress: number;
        completed: number;
        cancelled: number;
        on_hold: number;
    };
    monthlyRevenue: Array<{
        month: string;
        revenue: number;
        cost: number;
    }>;
    topRoutes: Array<{
        route?: string;
        route_name?: string;
        volume: number;
        revenue: number;
        profit: number;
    }>;
    costBreakdown: Array<{
        category: string;
        percentage: number;
        amount: number;
    }>;
    recentAlerts: Array<{
        type: string;
        message: string;
        time: string;
    }>;
    fleetUtilization: {
        total: number;
        active: number;
        utilization: number;
        byType: Array<{
            name: string;
            fleets_count: number;
        }>;
    };
    customerAnalytics: {
        topCustomers: Array<{
            name: string;
            expedition_count: number;
            total_revenue: number;
        }>;
        totalCustomers: number;
        activeCustomers: number;
    };
    vendorPerformance: {
        vendorStats: Array<{
            company: string;
            expedition_count: number;
            avg_cost: number;
        }>;
        totalVendors: number;
        activeVendors: number;
    };
    availableYears: number[];
    currentFilters: {
        showAllYear: boolean;
        selectedYear: number;
    };
}

const props = defineProps<DashboardProps>();

// Time filter state
const showAllYear = ref(props.currentFilters.showAllYear);
const selectedYear = ref(props.currentFilters.selectedYear);
const isLoading = ref(false);
const availableYears = ref<number[]>(props.availableYears);

// Use props data
const dashboardData = ref({
    kpis: props.kpis,
    expeditionStatus: props.expeditionStatus,
    monthlyRevenue: props.monthlyRevenue,
    topRoutes: props.topRoutes,
    costBreakdown: props.costBreakdown,
    recentAlerts: props.recentAlerts,
    fleetUtilization: props.fleetUtilization,
    customerAnalytics: props.customerAnalytics,
    vendorPerformance: props.vendorPerformance,
});

// Computed properties for better data handling
const totalExpeditions = computed(() => dashboardData.value.kpis.totalExpeditions);
const totalCancelledCharge = computed(() => dashboardData.value.kpis.totalCancelledCharge);
const totalRevenue = computed(() => dashboardData.value.kpis.totalRevenue);
const totalCost = computed(() => dashboardData.value.kpis.totalCost);
const profitMargin = computed(() => dashboardData.value.kpis.profitMargin);
const completedExpeditions = computed(() => dashboardData.value.kpis.completedExpeditions);
const onTimeDelivery = computed(() => dashboardData.value.kpis.onTimeDelivery);
const fleetUtilization = computed(() => dashboardData.value.kpis.fleetUtilization);

// Total status count for percentage calculation
const totalStatusCount = computed(() => {
    const status = dashboardData.value.expeditionStatus;
    return status.pending + status.in_progress + status.completed + status.cancelled + status.on_hold;
});

// Chart data
const chartData = computed(() => {
    const last6Months = dashboardData.value.monthlyRevenue.slice(-6);
    return {
        labels: last6Months.map(item => item.month),
        revenue: last6Months.map(item => item.revenue),
        cost: last6Months.map(item => item.cost),
        maxValue: Math.max(...last6Months.map(item => Math.max(item.revenue, item.cost)))
    };
});

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
};

const formatNumber = (num: number) => {
    return new Intl.NumberFormat('id-ID').format(num);
};

const formatPercentage = (num: number) => {
    return `${num.toFixed(1)}%`;
};

const getStatusColor = (status: string) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800 border-yellow-200',
        in_progress: 'bg-blue-100 text-blue-800 border-blue-200',
        completed: 'bg-green-100 text-green-800 border-green-200',
        cancelled: 'bg-red-100 text-red-800 border-red-200',
        on_hold: 'bg-orange-100 text-orange-800 border-orange-200'
    };
    return colors[status as keyof typeof colors] || colors.pending;
};

const getStatusDisplayName = (status: string) => {
    const displayNames = {
        pending: 'Pending',
        in_progress: 'In Progress',
        completed: 'Completed',
        cancelled: 'Cancelled',
        on_hold: 'On Hold'
    };
    return displayNames[status as keyof typeof displayNames] || status;
};

const getAlertIcon = (type: string) => {
    const icons = {
        warning: Clock,
        info: AlertCircle,
        success: CheckCircle,
        error: XCircle
    };
    return icons[type as keyof typeof icons] || AlertCircle;
};

const getAlertColor = (type: string) => {
    const colors = {
        warning: 'text-yellow-600 bg-yellow-50 border-yellow-200',
        info: 'text-blue-600 bg-blue-50 border-blue-200',
        success: 'text-green-600 bg-green-50 border-green-200',
        error: 'text-red-600 bg-red-50 border-red-200'
    };
    return colors[type as keyof typeof colors] || colors.info;
};

const getPieChartColor = (index: number) => {
    const colors = [
        '#3B82F6', // Blue
        '#10B981', // Green
        '#F59E0B', // Yellow
        '#EF4444', // Red
        '#8B5CF6', // Purple
        '#F97316'  // Orange
    ];
    return colors[index % colors.length];
};

// Utility functions
const getTrendIcon = (current: number, previous: number) => {
    if (current > previous) return ArrowUpRight;
    if (current < previous) return ArrowDownRight;
    return TrendingUp;
};

const getTrendColor = (current: number, previous: number) => {
    if (current > previous) return 'text-green-600';
    if (current < previous) return 'text-red-600';
    return 'text-gray-600';
};


// Fetch dashboard data with filters
const fetchDashboardData = async () => {
    isLoading.value = true;
    try {
        const params = showAllYear.value 
            ? { all_year: true }
            : { all_year: false, year: selectedYear.value };
        
        console.log('Fetching dashboard data with params:', params);
            
        router.get('/dashboard', params, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                // Update dashboard data with new data from server
                if (page.props.kpis) {
                    dashboardData.value.kpis = page.props.kpis as typeof dashboardData.value.kpis;
                }
                if (page.props.expeditionStatus) {
                    dashboardData.value.expeditionStatus = page.props.expeditionStatus as typeof dashboardData.value.expeditionStatus;
                }
                if (page.props.monthlyRevenue) {
                    dashboardData.value.monthlyRevenue = page.props.monthlyRevenue as typeof dashboardData.value.monthlyRevenue;
                }
                if (page.props.topRoutes) {
                    dashboardData.value.topRoutes = page.props.topRoutes as typeof dashboardData.value.topRoutes;
                }
                if (page.props.costBreakdown) {
                    dashboardData.value.costBreakdown = page.props.costBreakdown as typeof dashboardData.value.costBreakdown;
                }
                if (page.props.recentAlerts) {
                    dashboardData.value.recentAlerts = page.props.recentAlerts as typeof dashboardData.value.recentAlerts;
                }
                if (page.props.fleetUtilization) {
                    dashboardData.value.fleetUtilization = page.props.fleetUtilization as typeof dashboardData.value.fleetUtilization;
                }
                if (page.props.customerAnalytics) {
                    dashboardData.value.customerAnalytics = page.props.customerAnalytics as typeof dashboardData.value.customerAnalytics;
                }
                if (page.props.vendorPerformance) {
                    dashboardData.value.vendorPerformance = page.props.vendorPerformance as typeof dashboardData.value.vendorPerformance;
                }
            },
            onError: (errors) => {
                console.error('Error fetching dashboard data:', errors);
            },
            onFinish: () => {
                isLoading.value = false;
            }
        });
    } catch (error) {
        console.error('Error fetching dashboard data:', error);
        isLoading.value = false;
    }
};

// Watch for filter changes (only after initial load)
const isInitialLoad = ref(true);

watch([showAllYear, selectedYear], () => {
    if (!isInitialLoad.value) {
        fetchDashboardData();
    }
});

// Mark initial load as complete after component is mounted
onMounted(() => {
    isInitialLoad.value = false;
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6 overflow-x-auto">
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white truncate">Analytics Dashboard</h1>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 mt-1">Comprehensive overview of your expedition management system</p>
                </div>
                <div class="flex items-center gap-3 flex-shrink-0">
                    <span class="text-xs sm:text-sm text-gray-500 whitespace-nowrap">Last updated: {{ new Date().toLocaleString('id-ID') }}</span>
                </div>
            </div>

            <!-- Integrated Time Filter Section -->
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-700 rounded-2xl border border-blue-200 dark:border-gray-600 p-6 shadow-lg hover:shadow-xl transition-all duration-300 backdrop-blur-sm">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <!-- Left Side - Title and Description -->
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 p-3 bg-blue-100 dark:bg-blue-900/30 rounded-xl">
                            <Calendar class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">Time Period Analysis</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                {{ showAllYear ? 'Viewing comprehensive data across all time periods' : `Analyzing data for ${selectedYear}` }}
                            </p>
                        </div>
                    </div>

                    <!-- Right Side - Filter Controls -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                        <!-- All Year Toggle with Enhanced Design -->
                        <div class="flex items-center gap-3">
                            <div class="flex items-center gap-2">
                                <label class="relative inline-flex items-center cursor-pointer group">
                                    <input 
                                        type="checkbox" 
                                        v-model="showAllYear"
                                        class="sr-only peer"
                                    />
                                    <div class="w-12 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-gradient-to-r peer-checked:from-blue-500 peer-checked:to-indigo-600 shadow-lg"></div>
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">
                                        All Time
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Year Selector with Enhanced Design -->
                        <div class="flex items-center gap-3" v-if="!showAllYear">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Select Year:</span>
                                <div class="relative">
                                    <select 
                                        v-model="selectedYear"
                                        class="appearance-none bg-white dark:bg-gray-800 border-2 border-gray-200 dark:border-gray-600 rounded-xl px-4 py-2.5 pr-10 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm hover:shadow-md transition-all duration-200 min-w-[120px]"
                                        :disabled="isLoading"
                                    >
                                        <option v-for="year in availableYears" :key="year" :value="year">
                                            {{ year }}
                                        </option>
                                    </select>
                                    <ChevronDown class="absolute right-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" />
                                </div>
                            </div>
                        </div>

                        <!-- Loading Indicator with Enhanced Design -->
                        <div v-if="isLoading" class="flex items-center gap-2 px-4 py-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                            <Loader2 class="w-4 h-4 animate-spin text-blue-600 dark:text-blue-400" />
                            <span class="text-sm font-medium text-blue-700 dark:text-blue-300">Updating data...</span>
                        </div>

                        <!-- Data Summary Badge -->
                        <div v-if="!isLoading" class="flex items-center gap-2 px-3 py-2 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-600 shadow-sm">
                            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                {{ showAllYear ? 'All periods' : `${selectedYear} data` }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Cards Grid - 6 Cards in 2 Rows -->
            <div class="space-y-6" :class="{ 'opacity-75 transition-opacity duration-300': isLoading }">
                <!-- Row 1: Core Metrics -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Total Expeditions -->
                    <div class="bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/30 rounded-2xl border border-blue-200 dark:border-blue-700 p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-blue-700 dark:text-blue-300 uppercase tracking-wide mb-2">Total Expeditions</p>
                                <p class="text-3xl lg:text-4xl font-bold text-blue-900 dark:text-blue-100">{{ formatNumber(totalExpeditions) }}</p>
                                <p class="text-sm text-blue-600 dark:text-blue-400 mt-2">All shipments</p>
                            </div>
                            <div class="flex-shrink-0 p-4 bg-blue-500 rounded-2xl shadow-lg">
                                <Package class="w-8 h-8 text-white" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-blue-600 dark:text-blue-400">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Cancelled Charge -->
                    <div class="bg-gradient-to-br from-red-50 to-red-100 dark:from-red-900/20 dark:to-red-800/30 rounded-2xl border border-red-200 dark:border-red-700 p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-red-700 dark:text-red-300 uppercase tracking-wide mb-2">Total Cancelled Charge</p>
                                <p class="text-3xl lg:text-4xl font-bold text-red-900 dark:text-red-100">{{ formatCurrency(totalCancelledCharge) }}</p>
                                <p class="text-sm text-red-600 dark:text-red-400 mt-2">Cancelled expedition charges</p>
                            </div>
                            <div class="flex-shrink-0 p-4 bg-red-500 rounded-2xl shadow-lg">
                                <XCircle class="w-8 h-8 text-white" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-red-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-red-600 dark:text-red-400">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Cost -->
                    <div class="bg-gradient-to-br from-orange-50 to-orange-100 dark:from-orange-900/20 dark:to-orange-800/30 rounded-2xl border border-orange-200 dark:border-orange-700 p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-orange-700 dark:text-orange-300 uppercase tracking-wide mb-2">Total Cost</p>
                                <p class="text-3xl lg:text-4xl font-bold text-orange-900 dark:text-orange-100">{{ formatCurrency(totalCost) }}</p>
                                <p class="text-sm text-orange-600 dark:text-orange-400 mt-2">Operational expenses</p>
                            </div>
                            <div class="flex-shrink-0 p-4 bg-orange-500 rounded-2xl shadow-lg">
                                <TrendingDown class="w-8 h-8 text-white" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-orange-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-orange-600 dark:text-orange-400">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Revenue & Performance Metrics -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Total Revenue -->
                    <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 dark:from-emerald-900/20 dark:to-emerald-800/30 rounded-2xl border border-emerald-200 dark:border-emerald-700 p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300 uppercase tracking-wide mb-2">Total Revenue</p>
                                <p class="text-3xl lg:text-4xl font-bold text-emerald-900 dark:text-emerald-100">{{ formatCurrency(totalRevenue) }}</p>
                                <p class="text-sm text-emerald-600 dark:text-emerald-400 mt-2">This month</p>
                            </div>
                            <div class="flex-shrink-0 p-4 bg-emerald-500 rounded-2xl shadow-lg">
                                <TrendingUp class="w-8 h-8 text-white" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-emerald-600 dark:text-emerald-400">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Profit Margin -->
                    <div class="bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/30 rounded-2xl border border-purple-200 dark:border-purple-700 p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-purple-700 dark:text-purple-300 uppercase tracking-wide mb-2">Profit Margin</p>
                                <p class="text-3xl lg:text-4xl font-bold text-purple-900 dark:text-purple-100">{{ formatPercentage(profitMargin) }}</p>
                                <p class="text-sm text-purple-600 dark:text-purple-400 mt-2">Net profit ratio</p>
                            </div>
                            <div class="flex-shrink-0 p-4 bg-purple-500 rounded-2xl shadow-lg">
                                <BarChart3 class="w-8 h-8 text-white" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-purple-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-purple-600 dark:text-purple-400">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Completed Expeditions -->
                    <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 dark:from-indigo-900/20 dark:to-indigo-800/30 rounded-2xl border border-indigo-200 dark:border-indigo-700 p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-indigo-700 dark:text-indigo-300 uppercase tracking-wide mb-2">Completed Expeditions</p>
                                <p class="text-3xl lg:text-4xl font-bold text-indigo-900 dark:text-indigo-100">{{ formatNumber(completedExpeditions) }}</p>
                                <p class="text-sm text-indigo-600 dark:text-indigo-400 mt-2">Successfully delivered</p>
                            </div>
                            <div class="flex-shrink-0 p-4 bg-indigo-500 rounded-2xl shadow-lg">
                                <CheckCircle class="w-8 h-8 text-white" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-indigo-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-indigo-600 dark:text-indigo-400">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Analytics Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6" :class="{ 'opacity-75 transition-opacity duration-300': isLoading }">
                <!-- Revenue vs Cost Chart -->
                <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 lg:p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4 lg:mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base lg:text-lg font-semibold text-gray-900 dark:text-white">Revenue vs Cost Trend</h3>
                            <div class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 rounded-full">
                                <span class="text-xs font-medium text-blue-700 dark:text-blue-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <BarChart3 class="w-4 h-4 lg:w-5 lg:h-5 text-gray-400 flex-shrink-0" />
                    </div>
                    <div class="space-y-3 lg:space-y-4">
                        <div v-for="(item, index) in chartData.labels" :key="index" class="flex items-center gap-2 lg:gap-4">
                            <span class="text-xs lg:text-sm text-gray-600 dark:text-gray-400 w-8 lg:w-16 flex-shrink-0">{{ item }}</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex h-2 lg:h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                    <div 
                                        class="bg-green-500 h-full transition-all duration-300" 
                                        :style="{ width: (chartData.revenue[index] / chartData.maxValue * 100) + '%' }"
                                    ></div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0 min-w-0">
                                <div class="text-xs lg:text-sm font-medium text-green-600 truncate">{{ formatCurrency(chartData.revenue[index]) }}</div>
                                <div class="text-xs text-gray-500 truncate">{{ formatCurrency(chartData.cost[index]) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Expedition Status -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 lg:p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4 lg:mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base lg:text-lg font-semibold text-gray-900 dark:text-white">Expedition Status</h3>
                            <div class="px-2 py-1 bg-green-100 dark:bg-green-900/30 rounded-full">
                                <span class="text-xs font-medium text-green-700 dark:text-green-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <Activity class="w-4 h-4 lg:w-5 lg:h-5 text-gray-400 flex-shrink-0" />
                    </div>
                    <div class="space-y-3 lg:space-y-4">
                        <div v-for="(value, key) in dashboardData.expeditionStatus" :key="key" class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 lg:gap-3 min-w-0">
                                <div class="w-2 h-2 lg:w-3 lg:h-3 rounded-full flex-shrink-0" :class="getStatusColor(key).replace('bg-', 'bg-').replace('text-', 'text-').replace('border-', 'border-')"></div>
                                <span class="text-xs lg:text-sm font-medium text-gray-600 dark:text-gray-400 capitalize truncate">{{ getStatusDisplayName(key) }}</span>
                            </div>
                            <div class="flex items-center gap-1 lg:gap-2 flex-shrink-0">
                                <span class="text-sm lg:text-lg font-semibold text-gray-900 dark:text-white">{{ value }}</span>
                                <span class="text-xs lg:text-sm text-gray-500 whitespace-nowrap">({{ totalStatusCount > 0 ? ((value / totalStatusCount) * 100).toFixed(1) : 0 }}%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cost Breakdown and Top Routes -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-6" :class="{ 'opacity-75 transition-opacity duration-300': isLoading }">
                <!-- Cost Breakdown Pie Chart -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 lg:p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4 lg:mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base lg:text-lg font-semibold text-gray-900 dark:text-white">Cost Breakdown</h3>
                            <div class="px-2 py-1 bg-orange-100 dark:bg-orange-900/30 rounded-full">
                                <span class="text-xs font-medium text-orange-700 dark:text-orange-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <PieChart class="w-4 h-4 lg:w-5 lg:h-5 text-gray-400 flex-shrink-0" />
                    </div>
                    <div v-if="dashboardData.costBreakdown.length > 0" class="space-y-2 lg:space-y-3">
                        <div v-for="(item, index) in dashboardData.costBreakdown" :key="index" class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 lg:gap-3 min-w-0">
                                <div class="w-2 h-2 lg:w-3 lg:h-3 rounded-full flex-shrink-0" :style="{ backgroundColor: getPieChartColor(index) }"></div>
                                <span class="text-xs lg:text-sm text-gray-600 dark:text-gray-400 truncate">{{ item.category }}</span>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xs lg:text-sm font-medium text-gray-900 dark:text-white">{{ item.percentage }}%</div>
                                <div class="text-xs text-gray-500 truncate">{{ formatCurrency(item.amount) }}</div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-6 lg:py-8 text-gray-500">
                        <PieChart class="w-8 h-8 lg:w-12 lg:h-12 mx-auto mb-2 text-gray-300" />
                        <p class="text-xs lg:text-sm">No cost data available</p>
                    </div>
                </div>

                <!-- Top Performing Routes -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 lg:p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4 lg:mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base lg:text-lg font-semibold text-gray-900 dark:text-white">Top Performing Routes</h3>
                            <div class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 rounded-full">
                                <span class="text-xs font-medium text-purple-700 dark:text-purple-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <Target class="w-4 h-4 lg:w-5 lg:h-5 text-gray-400 flex-shrink-0" />
                    </div>
                    <div v-if="dashboardData.topRoutes.length > 0" class="space-y-3 lg:space-y-4">
                        <div v-for="(route, index) in dashboardData.topRoutes" :key="index" class="border-b border-gray-100 dark:border-gray-700 pb-3 last:border-b-0">
                            <div class="flex items-center justify-between mb-2 gap-3">
                                <span class="text-xs lg:text-sm font-medium text-gray-900 dark:text-white truncate">{{ route.route_name || route.route }}</span>
                                <span class="text-xs text-gray-500 flex-shrink-0">#{{ index + 1 }}</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-xs text-gray-500">
                                <span class="truncate">{{ route.volume }} exp</span>
                                <span class="truncate text-center">{{ formatCurrency(route.revenue) }}</span>
                                <span class="text-green-600 font-medium truncate text-right">{{ formatCurrency(route.profit) }}</span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-6 lg:py-8 text-gray-500">
                        <Target class="w-8 h-8 lg:w-12 lg:h-12 mx-auto mb-2 text-gray-300" />
                        <p class="text-xs lg:text-sm">No route data available</p>
                    </div>
                </div>
            </div>

            <!-- Customer and Vendor Analytics -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" :class="{ 'opacity-75 transition-opacity duration-300': isLoading }">
                <!-- Customer Analytics -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Customer Analytics</h3>
                            <div class="px-2 py-1 bg-emerald-100 dark:bg-emerald-900/30 rounded-full">
                                <span class="text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <Users class="w-5 h-5 text-gray-400" />
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Customers</span>
                                <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ dashboardData.customerAnalytics.totalCustomers }}</div>
                        </div>
                            <div class="text-center p-3 bg-blue-50 dark:bg-blue-900/30 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Active Customers</span>
                                <div class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1">{{ dashboardData.customerAnalytics.activeCustomers }}</div>
                            </div>
                        </div>
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white mb-3">Top Customers</h4>
                            <div v-if="dashboardData.customerAnalytics.topCustomers.length > 0" class="space-y-2">
                                <div v-for="(customer, index) in dashboardData.customerAnalytics.topCustomers.slice(0, 3)" :key="index" class="flex items-center justify-between text-sm">
                                    <span class="text-gray-600 dark:text-gray-400">{{ customer.name }}</span>
                                    <div class="text-right">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ customer.expedition_count }} expeditions</div>
                                        <div class="text-xs text-gray-500">{{ formatCurrency(customer.total_revenue) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 text-gray-500 text-sm">
                                No customer data available
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vendor Performance -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Vendor Performance</h3>
                            <div class="px-2 py-1 bg-amber-100 dark:bg-amber-900/30 rounded-full">
                                <span class="text-xs font-medium text-amber-700 dark:text-amber-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <Truck class="w-5 h-5 text-gray-400" />
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Vendors</span>
                                <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ dashboardData.vendorPerformance.totalVendors }}</div>
                        </div>
                            <div class="text-center p-3 bg-green-50 dark:bg-green-900/30 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Active Vendors</span>
                                <div class="text-2xl font-bold text-green-600 dark:text-green-400 mt-1">{{ dashboardData.vendorPerformance.activeVendors }}</div>
                            </div>
                        </div>
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white mb-3">Top Vendors</h4>
                            <div v-if="dashboardData.vendorPerformance.vendorStats.length > 0" class="space-y-2">
                                <div v-for="(vendor, index) in dashboardData.vendorPerformance.vendorStats.slice(0, 3)" :key="index" class="flex items-center justify-between text-sm">
                                    <span class="text-gray-600 dark:text-gray-400">{{ vendor.company }}</span>
                                    <div class="text-right">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ vendor.expedition_count }} expeditions</div>
                                        <div class="text-xs text-gray-500">Avg: {{ formatCurrency(vendor.avg_cost) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 text-gray-500 text-sm">
                                No vendor data available
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fleet Utilization and Recent Alerts -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6" :class="{ 'opacity-75 transition-opacity duration-300': isLoading }">
            <!-- Fleet Utilization Details -->
                <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-3">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Fleet Utilization Details</h3>
                        <div class="px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 rounded-full">
                            <span class="text-xs font-medium text-indigo-700 dark:text-indigo-300">
                                {{ showAllYear ? 'All time' : selectedYear }}
                            </span>
                        </div>
                    </div>
                    <Activity class="w-5 h-5 text-gray-400" />
                </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ dashboardData.fleetUtilization.total }}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Total Fleets</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400">{{ dashboardData.fleetUtilization.active }}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Active Fleets</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-purple-600 dark:text-purple-400">{{ Math.round(dashboardData.fleetUtilization.utilization) }}%</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Utilization Rate</div>
                    </div>
                </div>
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white mb-3">Utilization by Fleet Type</h4>
                        <div v-if="dashboardData.fleetUtilization.byType.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div v-for="(type, index) in dashboardData.fleetUtilization.byType" :key="index" class="p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ type.name }}</span>
                                <span class="text-lg font-semibold text-gray-900 dark:text-white">{{ type.fleets_count }}</span>
                            </div>
                        </div>
                    </div>
                        <div v-else class="text-center py-4 text-gray-500 text-sm">
                            No fleet type data available
                        </div>
                    </div>
                </div>

                <!-- Recent Alerts -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Alerts</h3>
                            <div class="px-2 py-1 bg-red-100 dark:bg-red-900/30 rounded-full">
                                <span class="text-xs font-medium text-red-700 dark:text-red-300">
                                    {{ showAllYear ? 'All time' : selectedYear }}
                                </span>
                            </div>
                        </div>
                        <AlertCircle class="w-5 h-5 text-gray-400" />
                    </div>
                    <div v-if="dashboardData.recentAlerts.length > 0" class="space-y-3">
                        <div v-for="(alert, index) in dashboardData.recentAlerts" :key="index" 
                             class="flex items-start gap-3 p-3 rounded-lg border" :class="getAlertColor(alert.type)">
                            <component :is="getAlertIcon(alert.type)" class="w-5 h-5 mt-0.5 flex-shrink-0" />
                            <div class="flex-1">
                                <p class="text-sm font-medium">{{ alert.message }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ alert.time }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-8 text-gray-500">
                        <AlertCircle class="w-12 h-12 mx-auto mb-2 text-gray-300" />
                        <p>No alerts at the moment</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm" :class="{ 'opacity-75 transition-opacity duration-300': isLoading }">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Quick Actions</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="/expeditions/create" class="flex items-center gap-3 p-4 text-left rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <Package class="w-5 h-5 text-blue-600" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">New Expedition</span>
                    </a>
                    <a href="/customers/create" class="flex items-center gap-3 p-4 text-left rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <Users class="w-5 h-5 text-green-600" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Add Customer</span>
                    </a>
                    <a href="/fleets" class="flex items-center gap-3 p-4 text-left rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <Truck class="w-5 h-5 text-purple-600" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Manage Fleet</span>
                    </a>
                    <a href="/expeditions/report" class="flex items-center gap-3 p-4 text-left rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <BarChart3 class="w-5 h-5 text-orange-600" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">View Reports</span>
                    </a>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Custom scrollbar for better UX */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Dark mode scrollbar */
.dark .overflow-x-auto::-webkit-scrollbar-track {
    background: #374151;
}

.dark .overflow-x-auto::-webkit-scrollbar-thumb {
    background: #6b7280;
}

.dark .overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: #9ca3af;
}

/* Smooth transitions */
.transition-all {
    transition: all 0.3s ease;
}

/* Hover effects */
.hover\:shadow-md:hover {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}
</style>

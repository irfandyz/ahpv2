<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { 
    Users, 
    Truck, 
    Building2, 
    ShoppingCart,
    UserCheck,
    Tag
} from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

// Props from controller
interface DashboardProps {
    stats: {
        total_customers: number;
        total_vendors: number;
        total_fleets: number;
        total_drivers: number;
        total_industry_sectors: number;
        total_orders: number;
    };
    recentOrders: Array<{
        id: number;
        order_number: string;
        status: string;
        customer: {
            name: string;
        };
        industry_sector: {
            name: string;
    };
        created_by: {
            name: string;
        };
        created_at: string;
    }>;
    error?: string;
}

const props = defineProps<DashboardProps>();

const statCards = [
    {
        title: 'Total Customers',
        value: props.stats.total_customers,
        icon: Users,
        color: 'text-blue-600',
        bgColor: 'bg-blue-50',
    },
    {
        title: 'Total Vendors',
        value: props.stats.total_vendors,
        icon: Building2,
        color: 'text-green-600',
        bgColor: 'bg-green-50',
    },
    {
        title: 'Total Fleets',
        value: props.stats.total_fleets,
        icon: Truck,
        color: 'text-purple-600',
        bgColor: 'bg-purple-50',
    },
    {
        title: 'Total Drivers',
        value: props.stats.total_drivers,
        icon: UserCheck,
        color: 'text-orange-600',
        bgColor: 'bg-orange-50',
    },
    {
        title: 'Industry Sectors',
        value: props.stats.total_industry_sectors,
        icon: Tag,
        color: 'text-indigo-600',
        bgColor: 'bg-indigo-50',
    },
    {
        title: 'Total Orders',
        value: props.stats.total_orders,
        icon: ShoppingCart,
        color: 'text-red-600',
        bgColor: 'bg-red-50',
    },
];

const getStatusColor = (status: string) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800',
        in_progress: 'bg-blue-100 text-blue-800',
        completed: 'bg-green-100 text-green-800',
        invoiced: 'bg-purple-100 text-purple-800',
        finished: 'bg-gray-100 text-gray-800',
        on_hold: 'bg-orange-100 text-orange-800',
        cancelled: 'bg-red-100 text-red-800',
    };
    return colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800';
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <!-- Error Message -->
            <div v-if="error" class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">
                            Error Loading Dashboard
                        </h3>
                        <div class="mt-2 text-sm text-red-700">
                            {{ error }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Welcome Section -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Welcome to Dashboard</h1>
                <p class="text-gray-600">Overview of your logistics management system</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div 
                    v-for="stat in statCards" 
                    :key="stat.title"
                    class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow"
                >
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div :class="[stat.bgColor, 'rounded-lg p-3']">
                                <component 
                                    :is="stat.icon" 
                                    :class="[stat.color, 'h-6 w-6']" 
                                />
                            </div>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">{{ stat.title }}</p>
                            <p class="text-2xl font-bold text-gray-900">{{ stat.value.toLocaleString() }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Recent Orders</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Order Number
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Customer
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Industry Sector
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Created By
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Created At
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-if="recentOrders.length === 0">
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                    No orders found
                                </td>
                            </tr>
                            <tr 
                                v-for="order in recentOrders" 
                                :key="order.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ order.order_number }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ order.customer.name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ order.industry_sector.name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="[getStatusColor(order.status), 'px-2 py-1 text-xs font-medium rounded-full']">
                                        {{ order.status.replace('_', ' ').toUpperCase() }}
                                </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ order.created_by.name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ formatDate(order.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
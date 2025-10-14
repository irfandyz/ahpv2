<template>
    <AppLayout title="Create Invoice">

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Page Header (Dashboard style) -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-2xl font-semibold leading-tight text-gray-900 dark:text-white tracking-tight">
                            Create New Invoice
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            Select an in-progress expedition to create an invoice
                        </p>
                    </div>
                    <Link
                        :href="route('invoices.index')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-gray-700 to-gray-900 text-white shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-600"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        <span class="font-medium">Back to Invoices</span>
                    </Link>
                </div>
                <!-- Filters -->
                <div class="mb-6 bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <form @submit.prevent="applyFilters" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <!-- Search -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Search
                                    </label>
                                    <input
                                        v-model="filters.search"
                                        type="text"
                                        placeholder="Order number or customer name..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>

                                <!-- Date From -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Date From
                                    </label>
                                    <input
                                        v-model="filters.date_from"
                                        type="date"
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>

                                <!-- Date To -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Date To
                                    </label>
                                    <input
                                        v-model="filters.date_to"
                                        type="date"
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div class="flex justify-end space-x-2">
                                <button
                                    type="button"
                                    @click="clearFilters"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600"
                                >
                                    Clear
                                </button>
                                <button
                                    type="submit"
                                    class="px-4 py-2 text-sm font-medium text-white rounded-xl shadow-sm bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                >
                                    Apply Filters
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Expeditions Table -->
                <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <div v-if="expeditions.data.length > 0" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50/70 dark:bg-gray-700/50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">No.</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Order Number
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Customer
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Route
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Type
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Input Date
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    <tr v-for="(expedition, idx) in expeditions.data" :key="expedition.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/70 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ idx + 1 }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ expedition.order_number }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900 dark:text-white">
                                                {{ expedition.customer?.name || 'N/A' }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900 dark:text-white">
                                                {{ expedition.route?.name || 'N/A' }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900 dark:text-white">
                                                <span v-if="expedition.expedition_type === 'fleet'">
                                                    Own Fleet
                                                </span>
                                                <span v-else-if="expedition.expedition_type === 'vendor'">
                                                    Vendor
                                                </span>
                                                <span v-else>N/A</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span
                                                :class="[
                                                    'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                                    getStatusBadgeClass(expedition.status)
                                                ]"
                                            >
                                                {{ getStatusLabel(expedition.status) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            {{ formatDate(expedition.input_date) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <Link
                                                :href="route('invoices.create-for-expedition', expedition.id)"
                                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-sm hover:shadow transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"
                                            >
                                                <FileText class="w-4 h-4" />
                                                <span>Create Invoice</span>
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Empty State -->
                        <div v-else class="text-center py-12">
                            <Truck class="mx-auto h-12 w-12 text-gray-400" />
                            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No in-progress expeditions found</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                No in-progress expeditions available for invoice creation.
                            </p>
                        </div>

                        <!-- Pagination -->
                        <div v-if="expeditions.data.length > 0" class="mt-6">
                            <Pagination :links="expeditions.links" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Pagination from '@/components/Pagination.vue';
import { ArrowLeft, FileText, Truck } from 'lucide-vue-next';

interface Expedition {
    id: number;
    order_number: string;
    status: string;
    input_date: string;
    expedition_type: 'vendor' | 'fleet';
    customer?: {
        name: string;
    };
    route?: {
        name: string;
    };
    fleet?: {
        plate_number: string;
    };
    vendor?: {
        company: string;
    };
}

interface Props {
    expeditions: {
        data: Expedition[];
        links: any[];
    };
    filters: {
        search?: string;
        date_from?: string;
        date_to?: string;
    };
}

const props = defineProps<Props>();

const filters = reactive({ ...props.filters });

const applyFilters = () => {
    router.get(route('invoices.create'), filters, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    Object.keys(filters).forEach(key => {
        filters[key as keyof typeof filters] = '';
    });
    applyFilters();
};

const getStatusBadgeClass = (status: string) => {
    const classes = {
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
        in_progress: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
        completed: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
        cancelled: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
        on_hold: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
    };
    return classes[status as keyof typeof classes] || classes.pending;
};

const getStatusLabel = (status: string) => {
    const labels = {
        pending: 'Pending',
        in_progress: 'In Progress',
        completed: 'Completed',
        cancelled: 'Cancelled',
        on_hold: 'On Hold',
    };
    return labels[status as keyof typeof labels] || status;
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

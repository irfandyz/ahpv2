<template>
    <AppLayout title="Invoices">

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Page Header (Dashboard style) -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-2xl font-semibold leading-tight text-gray-900 dark:text-white tracking-tight">
                            Invoice Management
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            Manage and track all invoices
                        </p>
                    </div>
                    <Link
                        :href="route('invoices.create')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"
                    >
                        <Plus class="w-4 h-4" />
                        <span class="font-medium">Create Invoice</span>
                    </Link>
                </div>
                <!-- Summary Header -->
                <div class="mb-8">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="rounded-2xl p-5 bg-white/70 dark:bg-gray-800/70 backdrop-blur border border-indigo-500/20 shadow-sm">
                            <div class="text-[11px] uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Total Invoices</div>
                            <div class="mt-2 text-3xl font-semibold text-gray-900 dark:text-white">{{ summary.total_invoices }}</div>
                        </div>
                        <div class="rounded-2xl p-5 bg-white/70 dark:bg-gray-800/70 backdrop-blur border border-blue-500/20 shadow-sm">
                            <div class="text-[11px] uppercase tracking-wider text-blue-600 dark:text-blue-300">Total Revenue</div>
                            <div class="mt-2 text-3xl font-semibold text-gray-900 dark:text-white">{{ formatCurrency(summary.total_revenue || 0) }}</div>
                        </div>
                        <div class="rounded-2xl p-5 bg-white/70 dark:bg-gray-800/70 backdrop-blur border border-orange-500/20 shadow-sm">
                            <div class="text-[11px] uppercase tracking-wider text-orange-600 dark:text-orange-300">Total Cost</div>
                            <div class="mt-2 text-3xl font-semibold text-gray-900 dark:text-white">{{ formatCurrency(summary.total_cost || 0) }}</div>
                        </div>
                        <div class="rounded-2xl p-5 bg-gradient-to-br from-emerald-500/10 to-emerald-500/0 dark:from-emerald-400/10 dark:to-transparent border border-emerald-500/20 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div class="text-[11px] uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Total Profit</div>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">Avg: {{ formatCurrency(summary.average_profit || 0) }}</span>
                            </div>
                            <div class="mt-2 text-3xl font-semibold text-gray-900 dark:text-white">{{ formatCurrency(summary.total_profit || 0) }}</div>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4">
                        <div class="rounded-2xl p-5 bg-white/70 dark:bg-gray-800/70 backdrop-blur border border-gray-200 dark:border-gray-700 shadow-sm">
                            <div class="text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Remaining Credit</div>
                            <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ formatCurrency(summary.remaining_credit || 0) }}</div>
                        </div>
                        <div class="rounded-2xl p-5 bg-white/70 dark:bg-gray-800/70 backdrop-blur border border-gray-200 dark:border-gray-700 shadow-sm">
                            <div class="text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">Remaining Debit</div>
                            <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ formatCurrency(summary.remaining_debit || 0) }}</div>
                        </div>
                    </div>
                </div>

                <!-- Filters Toggle -->
                <div class="mb-3 flex items-center justify-between">
                    <button
                        type="button"
                        @click="showFilters = !showFilters"
                        class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                    >
                        <span class="font-medium">Filters</span>
                        <span v-if="activeFilterCount > 0" class="ml-1 inline-flex items-center justify-center text-xs px-2 py-0.5 rounded-full bg-blue-600 text-white">
                            {{ activeFilterCount }}
                        </span>
                        <svg :class="['h-4 w-4 transition-transform', showFilters ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.08 1.04l-4.25 4.25a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                    </button>
                </div>

                <!-- Filters -->
                <transition name="fade" enter-active-class="transition ease-out duration-200" leave-active-class="transition ease-in duration-150" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0" leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 -translate-y-2">
                <div v-show="showFilters" class="mb-6 bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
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
                                        placeholder="Invoice number or order number..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>

                                <!-- Customer Search -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Customer
                                    </label>
                                    <input
                                        v-model="filters.customer"
                                        type="text"
                                        placeholder="Search by customer name..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>

                                <!-- Route Search -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Route
                                    </label>
                                    <input
                                        v-model="filters.route"
                                        type="text"
                                        placeholder="Search by route..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>

                                <!-- Origin Search -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Origin
                                    </label>
                                    <input
                                        v-model="filters.origin"
                                        type="text"
                                        placeholder="Search by origin..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>

                                <!-- Destination Search -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Destination
                                    </label>
                                    <input
                                        v-model="filters.destination"
                                        type="text"
                                        placeholder="Search by destination..."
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
                                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-xl shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                >
                                    Apply Filters
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                </transition>

                <!-- Invoices Table -->
                <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <div v-if="invoices.data.length > 0" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50/70 dark:bg-gray-700/50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            No.
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Invoice
                                        </th>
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
                                            Finance
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Credit
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Debit
                                        </th>
                                        
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    <tr 
                                        v-for="(invoice, idx) in invoices.data" 
                                        :key="invoice.id" 
                                        :class="[
                                            'hover:bg-gray-50 dark:hover:bg-gray-700/70 transition-colors',
                                            invoice.is_fully_paid ? 'bg-emerald-50 dark:bg-emerald-900/10' : ''
                                        ]"
                                    >
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            {{ idx + 1 }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900 dark:text-white">{{ invoice.invoice_number }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ formatDate(invoice.invoice_date) }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.order_number }}</div>
                                            <div v-if="invoice.expedition.input_date" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ formatDate(invoice.expedition.input_date) }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900 dark:text-white">
                                                {{ invoice.expedition.customer?.name || 'N/A' }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="space-y-1">
                                                <div class="text-sm text-gray-900 dark:text-white">
                                                    {{ (invoice.expedition.origin || 'N/A') }} → {{ (invoice.expedition.destination || 'N/A') }}
                                                </div>
                                                <div class="text-xs text-gray-600 dark:text-gray-400">
                                                    {{ invoice.expedition.route?.moda || 'N/A' }} - {{ invoice.expedition.route?.name || 'N/A' }}
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="space-y-1">
                                                <div class="text-sm text-gray-900 dark:text-white">
                                                    <span class="font-medium">Profit:</span> {{ formatCurrency((invoice.revenue || 0) - (invoice.cost || 0)) }}
                                                </div>
                                                <div class="text-xs text-gray-600 dark:text-gray-400">
                                                    <span class="font-medium">Revenue:</span> {{ formatCurrency(invoice.revenue || 0) }}
                                                </div>
                                                <div class="text-xs text-gray-600 dark:text-gray-400">
                                                    <span class="font-medium">Cost:</span> {{ formatCurrency(invoice.cost || 0) }}
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-col space-y-1">
                                                <!-- Amount or Paid Status -->
                                                <div>
                                                    <div v-if="!invoice.is_credit_paid" class="text-sm text-gray-900 dark:text-white">
                                                        {{ formatCurrency(invoice.remaining_credit || 0) }}
                                                    </div>
                                                    <span
                                                        v-if="invoice.is_credit_paid"
                                                        class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-800 dark:text-emerald-100"
                                                    >
                                                        Paid
                                                    </span>
                                                </div>
                                                
                                                <!-- Payment Type Badge -->
                                                <div class="flex items-center justify-center">
                                                    <span
                                                        :class="[
                                                            'inline-flex items-center px-1.5 py-0.5 text-xs font-medium rounded-md',
                                                            invoice.type_credit === 'cash' 
                                                                ? 'bg-blue-100 text-blue-700 dark:bg-blue-800 dark:text-blue-200' 
                                                                : 'bg-orange-100 text-orange-700 dark:bg-orange-800 dark:text-orange-200'
                                                        ]"
                                                    >
                                                        <div 
                                                            :class="[
                                                                'w-1 h-1 rounded-full mr-1',
                                                                invoice.type_credit === 'cash' 
                                                                    ? 'bg-blue-500 dark:bg-blue-300' 
                                                                    : 'bg-orange-500 dark:bg-orange-300'
                                                            ]"
                                                        ></div>
                                                        {{ invoice.type_credit === 'cash' ? 'Cash' : `TOP: ${invoice.due_date_credit || 0}d` }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-col space-y-1">
                                                <!-- Amount or Paid Status -->
                                                <div>
                                                    <div v-if="!invoice.is_debit_paid" class="text-sm text-gray-900 dark:text-white">
                                                        {{ formatCurrency(invoice.remaining_debit || 0) }}
                                                    </div>
                                                    <span
                                                        v-if="invoice.is_debit_paid"
                                                        class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-800 dark:text-emerald-100"
                                                    >
                                                        Paid
                                                    </span>
                                                </div>
                                                
                                                <!-- Payment Type Badge -->
                                                <div class="flex items-center justify-center">
                                                    <span
                                                        :class="[
                                                            'inline-flex items-center px-1.5 py-0.5 text-xs font-medium rounded-md',
                                                            invoice.type_debit === 'cash' 
                                                                ? 'bg-blue-100 text-blue-700 dark:bg-blue-800 dark:text-blue-200' 
                                                                : 'bg-orange-100 text-orange-700 dark:bg-orange-800 dark:text-orange-200'
                                                        ]"
                                                    >
                                                        <div 
                                                            :class="[
                                                                'w-1 h-1 rounded-full mr-1',
                                                                invoice.type_debit === 'cash' 
                                                                    ? 'bg-blue-500 dark:bg-blue-300' 
                                                                    : 'bg-orange-500 dark:bg-orange-300'
                                                            ]"
                                                        ></div>
                                                        {{ invoice.type_debit === 'cash' ? 'Cash' : `TOP: ${invoice.due_date_debit || 0}d` }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <Link
                                                :href="route('invoices.show', invoice.id)"
                                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-blue-200 text-blue-700 hover:text-white hover:bg-blue-600 dark:border-blue-700 dark:text-blue-300 dark:hover:text-white dark:hover:bg-blue-600 transition-colors shadow-sm"
                                                aria-label="Manage invoice"
                                            >
                                                <Settings class="w-4 h-4" />
                                                <span>Manage</span>
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Empty State -->
                        <div v-else class="text-center py-16">
                            <FileText class="mx-auto h-12 w-12 text-gray-400" />
                            <h3 class="mt-3 text-base font-medium text-gray-900 dark:text-white">No invoices found</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Get started by creating a new invoice.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="route('invoices.create')"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"
                                >
                                    <Plus class="w-4 h-4" />
                                    <span class="font-medium">Create Invoice</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div v-if="invoices.data.length > 0" class="mt-6">
                            <Pagination :links="invoices.links" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Pagination from '@/components/Pagination.vue';
import { Plus, FileText, Search, User, Map, MapPin, Calendar, Settings } from 'lucide-vue-next';

interface Invoice {
    id: number;
    invoice_number: string;
    invoice_date: string;
    revenue: number;
    cost: number;
    type_credit: string;
    type_debit: string;
    due_date_credit?: number;
    due_date_debit?: number;
    remaining_credit: number;
    remaining_debit: number;
    is_credit_paid: boolean;
    is_debit_paid: boolean;
    is_fully_paid: boolean;
    expedition: {
        order_number: string;
        origin: string;
        destination: string;
        route?: {
            name: string;
            moda?: string;
        };
        customer?: {
            name: string;
        };
        input_date?: string;
    };
}


interface Summary {
    total_invoices: number;
    total_revenue: number;
    total_cost: number;
    total_profit: number;
    average_profit: number;
    remaining_credit: number;
    remaining_debit: number;
    credit_paid: number;
    debit_paid: number;
    fully_paid: number;
}

interface Props {
    invoices: {
        data: Invoice[];
        links: any[];
    };
    filters: {
        search?: string;
        customer?: string;
        route?: string;
        origin?: string;
        destination?: string;
        date_from?: string;
        date_to?: string;
    };
    summary: Summary;
}

const props = defineProps<Props>();

const filters = reactive({ ...props.filters });

const showFilters = ref(false);

const activeFilterCount = computed(() => {
    const keys: (keyof typeof filters)[] = ['search', 'customer', 'route', 'origin', 'destination', 'date_from', 'date_to'];
    return keys.reduce((acc, key) => acc + (filters[key] ? 1 : 0), 0);
});

onMounted(() => {
    // Auto open when any filter active
    if (activeFilterCount.value > 0) {
        showFilters.value = true;
    }
});

const applyFilters = () => {
    router.get(route('invoices.index'), filters, {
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


const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

</script>

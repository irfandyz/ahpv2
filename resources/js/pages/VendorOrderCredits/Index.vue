<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { 
    Search, 
    Plus, 
    Eye,
    FileText,
    DollarSign,
    Calendar,
    AlertCircle,
    CheckCircle,
    Clock,
    Receipt
} from 'lucide-vue-next';
import { debounce } from 'lodash-es';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface Vendor {
    id: number;
    company: string;
}

interface VendorOrderCredit {
    id: number;
    invoice_number: string;
    total_cost: number;
    status: string;
    created_at: string;
    created_by: {
        name: string;
    };
    vendor_order_credit_cost_orders?: Array<{
        order_cost: {
            vendor: {
                company: string;
            };
        };
    }>;
    vendor_order_credit_details?: Array<{
        id: number;
        amount: number;
        approved_at: string;
    }>;
}

interface Props {
    vendorOrderCredits: {
        data: VendorOrderCredit[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    vendors: Vendor[];
    filters: {
        search: string;
        status: string;
        vendor_id: string;
        per_page: number;
    };
    financialSummary?: {
        total_cost: number;
        total_paid: number;
        total_outstanding: number;
    };
}

const props = defineProps<Props>();
const { canAccessVendorOrderCreditsFinance } = useRole();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Vendor Order Credits', href: '/vendor-order-credits' },
];

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const vendorId = ref(props.filters.vendor_id || '');

const debouncedSearch = debounce((value: string) => {
    router.get(route('vendor-order-credits.index'), 
        { search: value, status: status.value, vendor_id: vendorId.value },
        { 
            preserveState: true, 
            replace: true,
            preserveScroll: true
        }
    );
}, 300);

watch(search, (newValue) => {
    debouncedSearch(newValue);
});

watch([status, vendorId], () => {
    router.get(route('vendor-order-credits.index'), 
        { search: search.value, status: status.value, vendor_id: vendorId.value },
        { 
            preserveState: true, 
            replace: true,
            preserveScroll: true
        }
    );
});

const getStatusColor = (status: string) => {
    const colors = {
        unpaid: 'bg-red-50 text-red-800 border-red-200',
        pending_approval: 'bg-yellow-50 text-yellow-800 border-yellow-200',
        partially_paid: 'bg-blue-50 text-blue-800 border-blue-200',
        paid: 'bg-green-100 text-green-800 border-green-300',
    };
    return colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800 border-gray-200';
};

const getStatusLabel = (status: string) => {
    const labels = {
        unpaid: 'Unpaid',
        pending_approval: 'Pending Approval',
        partially_paid: 'Partially Paid',
        paid: 'Paid',
    };
    return labels[status as keyof typeof labels] || status;
};

const getStatusIcon = (status: string) => {
    if (status === 'paid') return CheckCircle;
    if (status === 'pending_approval') return Clock;
    if (status === 'partially_paid') return AlertCircle;
    return FileText;
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const moneyInt = (value: unknown): number => {
    if (value === null || value === undefined || value === '') return 0;
    if (typeof value === 'number') return Number.isFinite(value) ? Math.round(value) : 0;
    const n = Number(String(value).replace(/\s/g, ''));
    return Number.isFinite(n) ? Math.round(n) : 0;
};

// Calculate unpaid amount for each VOC
const getUnpaidAmount = (voc: VendorOrderCredit): number => {
    const totalCost = moneyInt(voc.total_cost);
    if (!voc.vendor_order_credit_details) return totalCost;

    const totalPaid = voc.vendor_order_credit_details
        .filter(detail => detail.approved_at)
        .reduce((sum, detail) => sum + moneyInt(detail.amount), 0);

    return totalCost - totalPaid;
};

// Get financial summary from backend (all data, not just paginated)
const totalCost = computed(() => {
    return props.financialSummary?.total_cost || 0;
});

const totalOutstanding = computed(() => {
    return props.financialSummary?.total_outstanding || 0;
});

const totalPaid = computed(() => {
    return props.financialSummary?.total_paid || 0;
});

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="Vendor Order Credits" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <div class="flex-shrink-0">
                            <div class="relative">
                                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                                    <Receipt class="h-8 w-8 text-white" />
                                </div>
                            </div>
                        </div>
                        <div class="text-white">
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Vendor Order Credits</h1>
                            <p class="mt-2 text-lg text-blue-200">Manage vendor order cost payments</p>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
                        <button
                            v-if="canAccessVendorOrderCreditsFinance()"
                            @click="router.visit(route('vendor-order-credits.create'))"
                            class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
                        >
                            <Plus class="mr-3 h-5 w-5" />
                            Create New
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6">
            <!-- Financial Summary Header -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-blue-600 font-medium mb-1">Total Cost</p>
                            <p class="text-2xl font-bold text-blue-900">{{ formatCurrency(totalCost) }}</p>
                        </div>
                        <DollarSign class="h-12 w-12 text-blue-600 opacity-50" />
                    </div>
                </div>

                <div class="bg-gradient-to-br from-red-50 to-rose-50 rounded-xl border border-red-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-red-600 font-medium mb-1">Total Outstanding</p>
                            <p class="text-2xl font-bold text-red-900">{{ formatCurrency(totalOutstanding) }}</p>
                        </div>
                        <AlertCircle class="h-12 w-12 text-red-600 opacity-50" />
                    </div>
                </div>

                <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-200/50 p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-green-600 font-medium mb-1">Total Paid</p>
                            <p class="text-2xl font-bold text-green-900">{{ formatCurrency(totalPaid) }}</p>
                        </div>
                        <CheckCircle class="h-12 w-12 text-green-600 opacity-50" />
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Search -->
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search invoice number..."
                            class="pl-10 pr-4 h-11"
                        />
                    </div>

                    <!-- Vendor Filter -->
                    <div>
                        <select 
                            v-model="vendorId"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="">All Vendors</option>
                            <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id.toString()">
                                {{ vendor.company }}
                            </option>
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <select 
                        v-model="status"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    >
                        <option value="">All Statuses</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="pending_approval">Pending Approval</option>
                        <option value="partially_paid">Partially Paid</option>
                        <option value="paid">Paid</option>
                    </select>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8 mt-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ props.vendorOrderCredits.total }}</p>
                        </div>
                        <Receipt class="h-12 w-12 text-blue-600" />
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Unpaid</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">
                                {{ props.vendorOrderCredits.data.filter(v => v.status === 'unpaid').length }}
                            </p>
                        </div>
                        <FileText class="h-12 w-12 text-gray-600" />
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Pending Approval</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">
                                {{ props.vendorOrderCredits.data.filter(v => v.status === 'pending_approval').length }}
                            </p>
                        </div>
                        <Clock class="h-12 w-12 text-yellow-600" />
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Paid</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">
                                {{ props.vendorOrderCredits.data.filter(v => v.status === 'paid').length }}
                            </p>
                        </div>
                        <CheckCircle class="h-12 w-12 text-green-600" />
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Invoice Number
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Vendor
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Total Cost
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Outstanding Amount
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Created By
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Date
                                </th>
                                <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr v-if="props.vendorOrderCredits.data.length === 0">
                                <td colspan="8" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <FileText class="h-12 w-12 text-gray-400 mb-3" />
                                        <p class="text-base font-semibold text-gray-900 mb-2">No Vendor Order Credits Found</p>
                                        <p class="text-sm text-gray-500 max-w-md">
                                            We couldn't find any vendor order credits that match your search criteria. 
                                            Try adjusting your filters or create a new vendor order credit to get started.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            <tr v-for="voc in props.vendorOrderCredits.data" :key="voc.id" 
                                class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm font-semibold text-gray-900">{{ voc.invoice_number }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm font-medium text-gray-900">{{ voc.vendor_order_credit_cost_orders?.[0]?.order_cost?.vendor?.company || '-' }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm font-medium text-gray-900">{{ formatCurrency(voc.total_cost) }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm font-medium text-red-600">{{ formatCurrency(getUnpaidAmount(voc)) }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <Badge :class="getStatusColor(voc.status)">
                                        <component :is="getStatusIcon(voc.status)" class="mr-1 h-3 w-3" />
                                        {{ getStatusLabel(voc.status) }}
                                    </Badge>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm text-gray-600">{{ voc.created_by.name }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm text-gray-600">{{ formatDate(voc.created_at) }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        @click="router.visit(route('vendor-order-credits.show', voc.id))"
                                        class="text-blue-600 hover:text-blue-700 hover:bg-blue-50"
                                    >
                                        <Eye class="mr-1 h-4 w-4" />
                                        Details
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="props.vendorOrderCredits.last_page > 1" class="px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-600">
                            Showing {{ props.vendorOrderCredits.from }} to {{ props.vendorOrderCredits.to }} of {{ props.vendorOrderCredits.total }} results
                        </div>
                        <div class="flex space-x-2">
                            <Button
                                v-if="props.vendorOrderCredits.current_page > 1"
                                variant="outline"
                                size="sm"
                                @click="router.get(route('vendor-order-credits.index'), { 
                                    search: search, 
                                    status: status,
                                    vendor_id: vendorId,
                                    page: props.vendorOrderCredits.current_page - 1 
                                })"
                            >
                                Previous
                            </Button>
                            <Button
                                v-if="props.vendorOrderCredits.current_page < props.vendorOrderCredits.last_page"
                                variant="outline"
                                size="sm"
                                @click="router.get(route('vendor-order-credits.index'), { 
                                    search: search, 
                                    status: status,
                                    vendor_id: vendorId,
                                    page: props.vendorOrderCredits.current_page + 1 
                                })"
                            >
                                Next
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

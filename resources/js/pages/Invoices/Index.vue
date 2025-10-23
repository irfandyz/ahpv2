<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { 
    Search, 
    Plus, 
    Eye, 
    Trash2, 
    Receipt,
    DollarSign,
    Calendar,
    Building2,
    FileText,
    XCircle,
    TrendingUp,
    CheckCircle,
    Clock,
    AlertCircle
} from 'lucide-vue-next';
import { debounce } from 'lodash-es';
import { type BreadcrumbItem } from '@/types';

interface Invoice {
    id: number;
    invoice_number: string;
    date: string;
    due_date: number;
    total_amount: number;
    type: string;
    status: string;
    description?: string;
    created_at: string;
    updated_at: string;
    customer: {
        id: number;
        name: string;
    };
    orders: Array<{
        id: number;
        order_number: string;
        sales_amount: number;
    }>;
}

interface InvoicesData {
    data: Invoice[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

interface Props {
    invoices: InvoicesData;
    filters: {
        search: string;
        per_page: number;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Invoices', href: '/invoices' },
];

// Search functionality
const search = ref(props.filters.search);
const perPage = ref(props.filters.per_page);

// Debounced search function
const debouncedSearch = debounce((value: string) => {
    router.get(route('invoices.index'), 
        { search: value, per_page: perPage.value },
        { 
            preserveState: true, 
            replace: true,
            preserveScroll: true
        }
    );
}, 300);

// Watch for search changes
watch(search, (newValue) => {
    debouncedSearch(newValue);
});

// Watch for per page changes
watch(perPage, (newValue) => {
    router.get(route('invoices.index'), 
        { search: search.value, per_page: newValue },
        { 
            preserveState: true, 
            replace: true,
            preserveScroll: true
        }
    );
});

// Clear search function
const clearSearch = () => {
    search.value = '';
    debouncedSearch('');
};

// Analysis computed properties
const totalInvoices = computed(() => props.invoices.total);
const pendingInvoices = computed(() => props.invoices.data.filter(invoice => invoice.status === 'pending').length);
const paidInvoices = computed(() => props.invoices.data.filter(invoice => invoice.status === 'paid').length);
const overdueInvoices = computed(() => {
    const today = new Date();
    return props.invoices.data.filter(invoice => {
        const invoiceDate = new Date(invoice.date);
        const dueDate = new Date(invoiceDate);
        dueDate.setDate(dueDate.getDate() + invoice.due_date);
        return invoice.status !== 'paid' && dueDate < today;
    }).length;
});

const totalInvoiceValue = computed(() => {
    return props.invoices.data.reduce((total, invoice) => total + invoice.total_amount, 0);
});

const averageInvoiceValue = computed(() => {
    if (totalInvoices.value === 0) return 0;
    return totalInvoiceValue.value / totalInvoices.value;
});

const collectionRate = computed(() => {
    if (totalInvoices.value === 0) return 0;
    return (paidInvoices.value / totalInvoices.value) * 100;
});

// Status functions
const getStatusColor = (status: string) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800 border-yellow-200',
        paid: 'bg-green-100 text-green-800 border-green-200',
        overdue: 'bg-red-100 text-red-800 border-red-200',
    };
    return colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800 border-gray-200';
};

const getStatusLabel = (status: string) => {
    const labels = {
        pending: 'PENDING',
        paid: 'PAID',
        overdue: 'OVERDUE',
    };
    return labels[status as keyof typeof labels] || status.toUpperCase();
};

const getTypeLabel = (type: string) => {
    const labels = {
        cash: 'Cash',
        term_of_payment: 'Term of Payment',
    };
    return labels[type as keyof typeof labels] || type;
};

// Format currency
const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

// Format date
const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

// Delete invoice
const deleteInvoice = (invoice: Invoice) => {
    if (confirm(`Are you sure you want to delete invoice ${invoice.invoice_number}?`)) {
        router.delete(route('invoices.destroy', invoice.id), {
            onSuccess: () => {
                // Success handled by Inertia
            },
        });
    }
};
</script>

<template>
    <Head title="Invoices" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;0.05&quot;%3E%3Ccircle cx=&quot;30&quot; cy=&quot;30&quot; r=&quot;2&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
            <div class="relative px-6 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-right">
                        <h1 class="text-3xl font-bold text-white mb-2">Invoice Management</h1>
                        <p class="text-purple-200 text-sm">Manage and track all invoice transactions</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <Link :href="route('invoices.create-step1')">
                            <Button class="bg-white/10 backdrop-blur-sm border border-white/20 text-white hover:bg-white/20 transition-all duration-300">
                                <Plus class="h-4 w-4 mr-2" />
                                Create Invoice
                            </Button>
                        </Link>
                    </div>
                </div>

                <!-- Analysis Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-8">
                    <!-- Total Invoices -->
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-200 text-sm mb-1">Total Invoices</p>
                                <p class="text-3xl font-bold text-white">{{ totalInvoices }}</p>
                            </div>
                            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                                <Receipt class="h-6 w-6 text-white" />
                            </div>
                        </div>
                    </div>

                    <!-- Total Invoice Value -->
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-200 text-sm mb-1">Total Value</p>
                                <p class="text-3xl font-bold text-white">{{ formatCurrency(totalInvoiceValue) }}</p>
                            </div>
                            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                                <DollarSign class="h-6 w-6 text-white" />
                            </div>
                        </div>
                    </div>

                    <!-- Paid Invoices -->
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-200 text-sm mb-1">Paid Invoices</p>
                                <p class="text-3xl font-bold text-white">{{ paidInvoices }}</p>
                            </div>
                            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                                <CheckCircle class="h-6 w-6 text-white" />
                            </div>
                        </div>
                    </div>

                    <!-- Overdue Invoices -->
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-200 text-sm mb-1">Overdue Invoices</p>
                                <p class="text-3xl font-bold text-white">{{ overdueInvoices }}</p>
                            </div>
                            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                                <AlertCircle class="h-6 w-6 text-white" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Metrics -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <!-- Average Invoice Value -->
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-200 text-sm mb-1">Average Invoice Value</p>
                                <p class="text-2xl font-bold text-white">{{ formatCurrency(averageInvoiceValue) }}</p>
                            </div>
                            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                                <TrendingUp class="h-6 w-6 text-white" />
                            </div>
                        </div>
                    </div>

                    <!-- Collection Rate -->
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-200 text-sm mb-1">Collection Rate</p>
                                <p class="text-2xl font-bold text-white">{{ collectionRate.toFixed(1) }}%</p>
                            </div>
                            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                                <Clock class="h-6 w-6 text-white" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6">
            <!-- Actions Bar -->
            <div class="flex flex-col sm:flex-row gap-4 mb-8">
                <!-- Search -->
                <div class="flex-1">
                    <div class="relative">
                        <Search class="absolute left-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search by invoice number, customer name, description..."
                            class="pl-12 pr-12 h-12 rounded-xl border-gray-200 bg-white transition-all duration-300 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 hover:border-gray-300"
                        />
                        <button
                            v-if="search"
                            @click="clearSearch"
                            class="absolute right-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400 hover:text-gray-600 transition-colors duration-200"
                        >
                            <XCircle class="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <!-- Per Page Selector -->
                <div class="flex items-center space-x-2">
                    <span class="text-sm text-gray-600">Show:</span>
                    <select
                        v-model="perPage"
                        class="h-12 px-4 rounded-xl border-gray-200 bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                    >
                        <option :value="10">10</option>
                        <option :value="15">15</option>
                        <option :value="25">25</option>
                        <option :value="50">50</option>
                    </select>
                </div>
            </div>

            <!-- Invoices Table -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Receipt class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>All Invoices</span>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Showing {{ invoices.from }} to {{ invoices.to }} of {{ invoices.total }} invoices
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-slate-50/80 border-b border-slate-200/50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Invoice #</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Customer</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Date</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Due Date</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Amount</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Type</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Status</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/50">
                                <tr v-for="invoice in invoices.data" :key="invoice.id" class="hover:bg-slate-50/50 transition-colors duration-200">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                                                <Receipt class="h-4 w-4 text-blue-600" />
                                            </div>
                                            <span class="font-medium text-gray-900">{{ invoice.invoice_number }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-lg flex items-center justify-center">
                                                <Building2 class="h-4 w-4 text-emerald-600" />
                                            </div>
                                            <span class="text-gray-900">{{ invoice.customer.name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <Calendar class="h-4 w-4 text-gray-400" />
                                            <span class="text-gray-700">{{ formatDate(invoice.date) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <Calendar class="h-4 w-4 text-gray-400" />
                                            <span class="text-gray-700">{{ invoice.due_date }} days</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-gray-900">{{ formatCurrency(invoice.total_amount) }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <Badge variant="outline" class="text-xs">
                                            {{ getTypeLabel(invoice.type) }}
                                        </Badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <Badge :class="getStatusColor(invoice.status)" class="text-xs font-medium">
                                            {{ getStatusLabel(invoice.status) }}
                                        </Badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <Link :href="route('invoices.show', invoice.id)">
                                                <Button variant="outline" size="sm" class="h-8 w-8 p-0 hover:bg-blue-50 hover:border-blue-300 transition-all duration-300">
                                                    <Eye class="h-4 w-4 text-blue-600" />
                                                </Button>
                                            </Link>
                                            <Button 
                                                @click="deleteInvoice(invoice)"
                                                variant="outline" 
                                                size="sm" 
                                                class="h-8 w-8 p-0 hover:bg-red-50 hover:border-red-300 transition-all duration-300"
                                            >
                                                <Trash2 class="h-4 w-4 text-red-600" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty State -->
                    <div v-if="invoices.data.length === 0" class="text-center py-12">
                        <div class="w-16 h-16 bg-gradient-to-br from-slate-100 to-slate-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <Receipt class="h-8 w-8 text-slate-400" />
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No invoices found</h3>
                        <p class="text-gray-600 mb-6">Get started by creating your first invoice.</p>
                        <Link :href="route('invoices.create-step1')">
                            <Button class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white">
                                <Plus class="h-4 w-4 mr-2" />
                                Create Invoice
                            </Button>
                        </Link>
                    </div>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="invoices.last_page > 1" class="mt-8 flex justify-center">
                <div class="flex items-center space-x-2">
                    <Link
                        v-if="invoices.current_page > 1"
                        :href="route('invoices.index', { page: invoices.current_page - 1, search: search, per_page: perPage })"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors duration-200"
                    >
                        Previous
                    </Link>
                    
                    <span class="px-4 py-2 text-sm text-gray-700">
                        Page {{ invoices.current_page }} of {{ invoices.last_page }}
                    </span>
                    
                    <Link
                        v-if="invoices.current_page < invoices.last_page"
                        :href="route('invoices.index', { page: invoices.current_page + 1, search: search, per_page: perPage })"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors duration-200"
                    >
                        Next
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

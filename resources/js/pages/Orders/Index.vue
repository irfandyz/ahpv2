<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { 
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { 
    Plus,
    Search,
    Eye,
    Edit,
    Trash2,
    Calendar,
    MapPin,
    Package,
    User,
    Building2,
    ArrowRight,
    CheckCircle,
    X,
    XCircle
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface Order {
    id: number;
    order_number: string;
    status: string;
    payment_status?: string;
    route_type?: string;
    load?: string;
    distance: number;
    etd: string;
    eta: string;
    origin: string;
    destination: string;
    description?: string;
    sales_amount: number;
    created_at: string;
    customer: {
        name: string;
    };
    consignee?: {
        company: string;
    };
    industry_sector: {
        name: string;
    };
    created_by: {
        name: string;
    };
}

interface Props {
    orders: {
        data: Order[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    filters: {
        search: string;
        per_page: number;
    };
}

const props = defineProps<Props>();
const { canAccessOrders } = useRole();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Orders', href: '/orders' },
];

const search = ref(props.filters.search);
const perPage = ref(props.filters.per_page);

// Dialog state
const showForwardDialog = ref(false);
const orderToForward = ref<Order | null>(null);
const isForwarding = ref(false);

const showCompleteDialog = ref(false);
const orderToComplete = ref<Order | null>(null);
const isCompleting = ref(false);

const showCancelDialog = ref(false);
const orderToCancel = ref<Order | null>(null);
const isCancelling = ref(false);
const cancelCharge = ref('');

// Analysis computed properties
const totalOrders = computed(() => props.orders.total);
const deliveredOrders = computed(() => props.orders.data.filter(order => order.status === 'delivered').length);
const activeOrders = computed(() => props.orders.data.filter(order => ['delivery_order', 'pick_up', 'on_going'].includes(order.status)).length);
const cancelledOrders = computed(() => props.orders.data.filter(order => order.status === 'cancelled').length);

const totalSalesValue = computed(() => {
    return props.orders.data.reduce((total, order) => total + (order.sales_amount || 0), 0);
});

const averageOrderValue = computed(() => {
    if (totalOrders.value === 0) return 0;
    return totalSalesValue.value / totalOrders.value;
});

const completionRate = computed(() => {
    if (totalOrders.value === 0) return 0;
    return (deliveredOrders.value / totalOrders.value) * 100;
});

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const getStatusColor = (status: string) => {
    const colors = {
        delivery_order: 'bg-gradient-to-r from-yellow-400 to-orange-400 text-white border border-yellow-500',
        pick_up: 'bg-gradient-to-r from-blue-400 to-indigo-400 text-white border border-blue-500',
        on_going: 'bg-gradient-to-r from-purple-400 to-violet-400 text-white border border-purple-500',
        delivered: 'bg-gradient-to-r from-green-400 to-emerald-400 text-white border border-green-500',
        cancelled: 'bg-gradient-to-r from-red-400 to-red-500 text-white border border-red-500',
    };
    return colors[status as keyof typeof colors] || 'bg-gradient-to-r from-gray-400 to-gray-500 text-white border border-gray-500';
};

const getStatusLabel = (status: string) => {
    const labels = {
        delivery_order: 'DELIVERY ORDER',
        pick_up: 'PICK UP',
        on_going: 'ON GOING',
        delivered: 'DELIVERED',
        cancelled: 'CANCELLED',
    };
    return labels[status as keyof typeof labels] || status.toUpperCase();
};


const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const handlePerPageChange = (value: string) => {
    perPage.value = parseInt(value);
    router.get(route('orders.index'), {
        search: search.value,
        per_page: perPage.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const clearSearch = () => {
    search.value = '';
    router.get(route('orders.index'), {
        search: '',
        per_page: perPage.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

// Watch for search changes with debounce
let searchTimeout: ReturnType<typeof setTimeout>;
watch(search, (newValue) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(route('orders.index'), {
            search: newValue,
            per_page: perPage.value,
        }, {
            preserveState: true,
            replace: true,
        });
    }, 500); // 500ms debounce
});

const deleteOrder = (order: Order) => {
    if (confirm(`Are you sure you want to delete order ${order.order_number}?`)) {
        router.delete(route('orders.destroy', order.id));
    }
};

const openForwardDialog = (order: Order) => {
    orderToForward.value = order;
    showForwardDialog.value = true;
};

const closeForwardDialog = () => {
    showForwardDialog.value = false;
    orderToForward.value = null;
    isForwarding.value = false;
};

const forwardOrder = async () => {
    if (!orderToForward.value) return;
    
    isForwarding.value = true;
    
    // Determine next status based on current status
    let nextStatus = '';
    if (orderToForward.value.status === 'delivery_order') {
        nextStatus = 'pick_up';
    } else if (orderToForward.value.status === 'pick_up') {
        nextStatus = 'on_going';
    }
    
    try {
        await router.patch(route('orders.forward', orderToForward.value.id), {
            status: nextStatus
        }, {
            onSuccess: () => {
                closeForwardDialog();
                // Optionally show success message
            },
            onError: (errors) => {
                console.error('Error forwarding order:', errors);
                isForwarding.value = false;
            }
        });
    } catch (error) {
        console.error('Error forwarding order:', error);
        isForwarding.value = false;
    }
};

const openCompleteDialog = (order: Order) => {
    orderToComplete.value = order;
    showCompleteDialog.value = true;
};

const closeCompleteDialog = () => {
    showCompleteDialog.value = false;
    orderToComplete.value = null;
    isCompleting.value = false;
};

const completeOrder = async () => {
    if (!orderToComplete.value) return;
    
    isCompleting.value = true;
    
    try {
        await router.patch(route('orders.complete', orderToComplete.value.id), {
            status: 'delivered'
        }, {
            onSuccess: () => {
                closeCompleteDialog();
                // Optionally show success message
            },
            onError: (errors) => {
                console.error('Error completing order:', errors);
                isCompleting.value = false;
            }
        });
    } catch (error) {
        console.error('Error completing order:', error);
        isCompleting.value = false;
    }
};

const openCancelDialog = (order: Order) => {
    orderToCancel.value = order;
    cancelCharge.value = '';
    showCancelDialog.value = true;
};

const closeCancelDialog = () => {
    showCancelDialog.value = false;
    orderToCancel.value = null;
    isCancelling.value = false;
    cancelCharge.value = '';
};

const cancelOrder = async () => {
    if (!orderToCancel.value) return;
    
    isCancelling.value = true;
    
    try {
        await router.patch(route('orders.cancel', orderToCancel.value.id), {
            status: 'cancelled',
            charge_amount: cancelCharge.value ? parseInt(cancelCharge.value) : null
        }, {
            onSuccess: () => {
                closeCancelDialog();
                // Optionally show success message
            },
            onError: (errors) => {
                console.error('Error cancelling order:', errors);
                isCancelling.value = false;
            }
        });
    } catch (error) {
        console.error('Error cancelling order:', error);
        isCancelling.value = false;
    }
};
</script>

<template>
    <Head title="Orders" />
    
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;0.05&quot;%3E%3Ccircle cx=&quot;30&quot; cy=&quot;30&quot; r=&quot;2&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
            <div class="relative px-6 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-right">
                        <h1 class="text-3xl font-bold text-white mb-2">Orders Management</h1>
                        <p class="text-purple-200 text-sm">Manage your logistics orders efficiently</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <Link v-if="canAccessOrders()" :href="route('orders.create')">
                            <Button class="bg-white/10 border-white/20 text-white hover:bg-white/20 backdrop-blur-sm transition-all duration-300 hover:scale-105">
                                <Plus class="h-4 w-4 mr-2" />
                                Create Order
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-8 p-8 bg-gradient-to-br from-gray-50 via-purple-50/30 to-indigo-50/30 min-h-screen">

            <!-- Orders Analysis Header -->
            <div class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-blue-500/10 hover:shadow-2xl hover:shadow-blue-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl">
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50 px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Package class="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">Orders Analysis</h2>
                            <p class="text-sm text-gray-600">Financial and business metrics overview</p>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <!-- 2x2 Grid Layout -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Total Orders -->
                        <div class="bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-xl flex items-center justify-center">
                                        <Package class="h-6 w-6 text-emerald-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-600 mb-1">Total Orders</div>
                                        <div class="text-2xl font-bold text-emerald-700">{{ totalOrders }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">All Time</div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Sales Value -->
                        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                                        <Package class="h-6 w-6 text-blue-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-600 mb-1">Total Sales Value</div>
                                        <div class="text-2xl font-bold text-blue-700">{{ formatCurrency(totalSalesValue) }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">Revenue</div>
                                </div>
                            </div>
                        </div>

                        <!-- Delivered Orders -->
                        <div class="bg-gradient-to-br from-green-50 to-emerald-50 border border-green-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center">
                                        <CheckCircle class="h-6 w-6 text-green-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-600 mb-1">Delivered Orders</div>
                                        <div class="text-2xl font-bold text-green-700">{{ deliveredOrders }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">{{ completionRate.toFixed(1) }}%</div>
                                </div>
                            </div>
                        </div>

                        <!-- Average Order Value -->
                        <div class="bg-gradient-to-br from-purple-50 to-violet-50 border border-purple-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-violet-100 rounded-xl flex items-center justify-center">
                                        <Package class="h-6 w-6 text-purple-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-600 mb-1">Average Order Value</div>
                                        <div class="text-2xl font-bold text-purple-700">{{ formatCurrency(averageOrderValue) }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">Per Order</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Metrics Row -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                        <!-- Active Orders -->
                        <div class="bg-gradient-to-br from-orange-50 to-amber-50 border border-orange-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-amber-100 rounded-lg flex items-center justify-center">
                                    <Calendar class="h-4 w-4 text-orange-600" />
                                </div>
                                <div>
                                    <div class="text-xs font-medium text-gray-600">Active Orders</div>
                                    <div class="text-lg font-bold text-orange-700">{{ activeOrders }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Cancelled Orders -->
                        <div class="bg-gradient-to-br from-red-50 to-rose-50 border border-red-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-red-100 to-rose-100 rounded-lg flex items-center justify-center">
                                    <X class="h-4 w-4 text-red-600" />
                                </div>
                                <div>
                                    <div class="text-xs font-medium text-gray-600">Cancelled Orders</div>
                                    <div class="text-lg font-bold text-red-700">{{ cancelledOrders }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Completion Rate -->
                        <div class="bg-gradient-to-br from-indigo-50 to-blue-50 border border-indigo-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-indigo-100 to-blue-100 rounded-lg flex items-center justify-center">
                                    <CheckCircle class="h-4 w-4 text-indigo-600" />
                                </div>
                                <div>
                                    <div class="text-xs font-medium text-gray-600">Completion Rate</div>
                                    <div class="text-lg font-bold text-indigo-700">{{ completionRate.toFixed(1) }}%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Filters -->
            <div class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-blue-500/10 hover:shadow-2xl hover:shadow-blue-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl">
                <div class="p-6">
                    <div class="flex items-center space-x-4">
                        <div class="flex-1">
                            <div class="relative">
                                <Search class="absolute left-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
                                <Input
                                    v-model="search"
                                    type="text"
                                    placeholder="Search by order number, customer name, origin, destination..."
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
                        <div class="flex items-center space-x-3">
                            <span class="text-sm font-semibold text-gray-700">Show:</span>
                            <select 
                                :value="perPage.toString()" 
                                @change="handlePerPageChange(($event.target as HTMLSelectElement).value)"
                                class="w-24 h-12 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 transition-colors duration-200 cursor-pointer px-3 text-sm font-medium text-gray-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 focus:outline-none"
                            >
                                <option value="10">10</option>
                                <option value="15">15</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Orders Table -->
            <div class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-emerald-500/10 hover:shadow-2xl hover:shadow-emerald-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50 px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <div class="p-2 bg-emerald-100 rounded-lg">
                            <Package class="h-5 w-5 text-emerald-600" />
                        </div>
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">Orders List</h2>
                            <p class="text-sm text-gray-600">Total {{ orders.total }} orders found</p>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gradient-to-r from-gray-50 to-gray-100/50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <Package class="h-4 w-4 text-gray-500" />
                                        <span>Order Number</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <User class="h-4 w-4 text-gray-500" />
                                        <span>Customer</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <Building2 class="h-4 w-4 text-gray-500" />
                                        <span>Industry Sector</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <MapPin class="h-4 w-4 text-gray-500" />
                                        <span>Route</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <Package class="h-4 w-4 text-gray-500" />
                                        <span>Load</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <Package class="h-4 w-4 text-gray-500" />
                                        <span>Status</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <Calendar class="h-4 w-4 text-gray-500" />
                                        <span>ETD</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <User class="h-4 w-4 text-gray-500" />
                                        <span>Created By</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <tr v-if="orders.data.length === 0">
                                <td colspan="8" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center space-y-4">
                                        <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
                                            <Package class="h-10 w-10 text-gray-400" />
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-medium text-gray-700 mb-2">No orders found</h3>
                                            <p class="text-gray-500">Try adjusting your search criteria or create a new order.</p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr 
                                v-for="order in orders.data" 
                                :key="order.id"
                                class="hover:bg-gradient-to-r hover:from-blue-50/50 hover:to-indigo-50/50 transition-all duration-300 group"
                            >
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                                            <Package class="h-5 w-5 text-blue-600" />
                                        </div>
                                        <div>
                                            <span class="text-sm font-semibold text-gray-900 group-hover:text-blue-700 transition-colors duration-300">
                                                {{ order.order_number }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center">
                                            <User class="h-4 w-4 text-green-600" />
                                        </div>
                                        <span class="text-sm text-gray-900 font-medium">
                                            {{ order.customer.name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-violet-100 rounded-full flex items-center justify-center">
                                            <Building2 class="h-4 w-4 text-purple-600" />
                                        </div>
                                        <span class="text-sm text-gray-900">
                                            {{ order.industry_sector.name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-amber-100 rounded-full flex items-center justify-center">
                                            <MapPin class="h-4 w-4 text-orange-600" />
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="text-sm font-medium text-gray-900">
                                                {{ order.route_type ? order.route_type.replace('_', ' ').toUpperCase() : 'N/A' }}
                                            </span>
                                            <span class="text-xs text-gray-500">
                                                {{ order.origin }} → {{ order.destination }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-br from-cyan-100 to-blue-100 rounded-full flex items-center justify-center">
                                            <Package class="h-4 w-4 text-cyan-600" />
                                        </div>
                                        <span class="text-sm text-gray-900">
                                            {{ order.load || 'N/A' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <Badge :class="getStatusColor(order.status)" class="px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                            {{ getStatusLabel(order.status) }}
                                        </Badge>
                                        <Badge 
                                            v-if="order.status === 'delivery_order'"
                                            @click="openForwardDialog(order)"
                                            class="px-3 py-1 rounded-full text-xs font-semibold shadow-lg bg-gradient-to-r from-emerald-500 to-teal-500 text-white hover:from-emerald-600 hover:to-teal-600 cursor-pointer transition-all duration-300 hover:scale-105 flex items-center space-x-1 border border-emerald-600"
                                        >
                                            <ArrowRight class="h-3 w-3" />
                                        </Badge>
                                        <Badge 
                                            v-if="order.status === 'pick_up'"
                                            @click="openForwardDialog(order)"
                                            class="px-3 py-1 rounded-full text-xs font-semibold shadow-lg bg-gradient-to-r from-emerald-500 to-teal-500 text-white hover:from-emerald-600 hover:to-teal-600 cursor-pointer transition-all duration-300 hover:scale-105 flex items-center space-x-1 border border-emerald-600"
                                        >
                                            <ArrowRight class="h-3 w-3" />
                                        </Badge>
                                        <Badge 
                                            v-if="order.status === 'on_going'"
                                            @click="openCompleteDialog(order)"
                                            class="px-3 py-1 rounded-full text-xs font-semibold shadow-lg bg-gradient-to-r from-purple-500 to-violet-500 text-white hover:from-purple-600 hover:to-violet-600 cursor-pointer transition-all duration-300 hover:scale-105 flex items-center space-x-1 border border-purple-600"
                                        >
                                            <CheckCircle class="h-3 w-3" />
                                        </Badge>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-br from-rose-100 to-pink-100 rounded-full flex items-center justify-center">
                                            <Calendar class="h-4 w-4 text-rose-600" />
                                        </div>
                                        <span class="text-sm text-gray-900 font-medium">
                                            {{ formatDate(order.etd) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                    {{ order.created_by.name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <Link :href="route('orders.show', order.id)">
                                            <Button variant="outline" size="sm" class="bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100 hover:border-blue-300 transition-all duration-300 hover:scale-105">
                                                <Eye class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Link v-if="order.status === 'delivery_order'" :href="route('orders.edit', order.id)">
                                            <Button variant="outline" size="sm" class="bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 transition-all duration-300 hover:scale-105">
                                                <Edit class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Button 
                                            v-if="order.status === 'delivery_order'"
                                            variant="outline" 
                                            size="sm"
                                            @click="deleteOrder(order)"
                                            class="bg-red-50 border-red-200 text-red-700 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                        <Button 
                                            v-if="order.status !== 'delivery_order' && order.status !== 'delivered' && order.status !== 'cancelled'"
                                            variant="outline" 
                                            size="sm"
                                            @click="openCancelDialog(order)"
                                            class="bg-red-50 border-red-200 text-red-700 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105"
                                        >
                                            <X class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Enhanced Pagination -->
                <div v-if="orders.last_page > 1" class="bg-gradient-to-r from-gray-50 to-gray-100/50 border-t border-gray-200/50 px-6 py-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                                <Package class="h-5 w-5 text-blue-600" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-700">
                                    Showing {{ orders.from }} to {{ orders.to }} of {{ orders.total }} results
                                </p>
                                <p class="text-xs text-gray-500">Page {{ orders.current_page }} of {{ orders.last_page }}</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            <Button 
                                variant="outline" 
                                size="sm"
                                :disabled="orders.current_page === 1"
                                @click="router.get(orders.current_page - 1 === 1 ? route('orders.index') : route('orders.index', { page: orders.current_page - 1 }))"
                                class="bg-white border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition-all duration-300 hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                            >
                                Previous
                            </Button>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm font-semibold text-gray-700 bg-white px-3 py-2 rounded-lg border border-gray-200">
                                    {{ orders.current_page }}
                                </span>
                                <span class="text-sm text-gray-500">of</span>
                                <span class="text-sm font-semibold text-gray-700">{{ orders.last_page }}</span>
                            </div>
                            <Button 
                                variant="outline" 
                                size="sm"
                                :disabled="orders.current_page === orders.last_page"
                                @click="router.get(route('orders.index', { page: orders.current_page + 1 }))"
                                class="bg-white border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition-all duration-300 hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                            >
                                Next
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Forward Order Dialog -->
        <Dialog :open="showForwardDialog" @update:open="closeForwardDialog">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center">
                            <ArrowRight class="h-5 w-5 text-green-600" />
                        </div>
                        <span>Forward Order</span>
                    </DialogTitle>
                    <DialogDescription class="text-gray-600">
                        Are you sure you want to forward this order to the next status?
                    </DialogDescription>
                </DialogHeader>
                
                <div v-if="orderToForward" class="py-4">
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl p-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                                <Package class="h-6 w-6 text-blue-600" />
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900">{{ orderToForward.order_number }}</h4>
                                <p class="text-sm text-gray-600">{{ orderToForward.customer.name }}</p>
                                <p class="text-xs text-gray-500">{{ orderToForward.origin }} → {{ orderToForward.destination }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-4 bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200/50 rounded-xl">
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-gradient-to-br from-yellow-100 to-orange-100 rounded-full flex items-center justify-center">
                                <span class="text-sm font-semibold text-yellow-700">P</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Current Status: {{ getStatusLabel(orderToForward.status) }}</p>
                                <p class="text-xs text-gray-500">Will be changed to: {{ orderToForward.status === 'delivery_order' ? 'PICK UP' : 'ON GOING' }}</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-gray-400" />
                            <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                                <span class="text-sm font-semibold text-blue-700">{{ orderToForward.status === 'delivery_order' ? 'PU' : 'OG' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <DialogFooter class="flex space-x-3">
                    <Button 
                        variant="outline" 
                        @click="closeForwardDialog"
                        :disabled="isForwarding"
                        class="flex-1"
                    >
                        Cancel
                    </Button>
                    <Button 
                        @click="forwardOrder"
                        :disabled="isForwarding"
                        class="flex-1 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white"
                    >
                        <CheckCircle v-if="!isForwarding" class="h-4 w-4 mr-2" />
                        <span v-if="isForwarding">Forwarding...</span>
                        <span v-else>Forward Order</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        
        <!-- Complete Order Dialog -->
        <Dialog :open="showCompleteDialog" @update:open="closeCompleteDialog">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                            <CheckCircle class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Complete Order</span>
                    </DialogTitle>
                    <DialogDescription class="text-gray-600">
                        Are you sure you want to mark this order as "Delivered"?
                    </DialogDescription>
                </DialogHeader>
                
                <div v-if="orderToComplete" class="py-4">
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl p-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                                <Package class="h-6 w-6 text-blue-600" />
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900">{{ orderToComplete.order_number }}</h4>
                                <p class="text-sm text-gray-600">{{ orderToComplete.customer.name }}</p>
                                <p class="text-xs text-gray-500">{{ orderToComplete.origin }} → {{ orderToComplete.destination }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl">
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                                <span class="text-sm font-semibold text-blue-700">IP</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Current Status: ON GOING</p>
                                <p class="text-xs text-gray-500">Will be changed to: DELIVERED</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-gray-400" />
                            <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-4 w-4 text-green-600" />
                            </div>
                        </div>
                    </div>
                </div>
                
                <DialogFooter class="flex space-x-3">
                    <Button 
                        variant="outline" 
                        @click="closeCompleteDialog"
                        :disabled="isCompleting"
                        class="flex-1"
                    >
                        Cancel
                    </Button>
                    <Button 
                        @click="completeOrder"
                        :disabled="isCompleting"
                        class="flex-1 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white"
                    >
                        <CheckCircle v-if="!isCompleting" class="h-4 w-4 mr-2" />
                        <span v-if="isCompleting">Completing...</span>
                        <span v-else>Complete Order</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        
        <!-- Cancel Order Dialog -->
        <Dialog :open="showCancelDialog" @update:open="closeCancelDialog">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-red-100 to-pink-100 rounded-full flex items-center justify-center">
                            <X class="h-5 w-5 text-red-600" />
                        </div>
                        <span>Cancel Order</span>
                    </DialogTitle>
                    <DialogDescription class="text-gray-600">
                        Are you sure you want to cancel this order? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                
                <div v-if="orderToCancel" class="py-4">
                    <div class="bg-gradient-to-r from-red-50 to-pink-50 border border-red-200/50 rounded-xl p-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-red-100 to-pink-100 rounded-full flex items-center justify-center">
                                <Package class="h-6 w-6 text-red-600" />
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900">{{ orderToCancel.order_number }}</h4>
                                <p class="text-sm text-gray-600">{{ orderToCancel.customer.name }}</p>
                                <p class="text-xs text-gray-500">{{ orderToCancel.origin }} → {{ orderToCancel.destination }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-4 bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200/50 rounded-xl">
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-gradient-to-br from-yellow-100 to-orange-100 rounded-full flex items-center justify-center">
                                <span class="text-sm font-semibold text-yellow-700">{{ orderToCancel.status.charAt(0).toUpperCase() }}</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Current Status: {{ getStatusLabel(orderToCancel.status) }}</p>
                                <p class="text-xs text-gray-500">Will be changed to: CANCELLED</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-gray-400" />
                            <div class="w-8 h-8 bg-gradient-to-br from-red-100 to-pink-100 rounded-full flex items-center justify-center">
                                <X class="h-4 w-4 text-red-600" />
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Cancellation Charge (Optional)
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500 text-sm">Rp</span>
                            <input
                                v-model="cancelCharge"
                                type="number"
                                placeholder="Enter charge amount"
                                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all duration-300"
                            />
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Leave empty if no charge applies</p>
                    </div>
                </div>
                
                <DialogFooter class="flex space-x-3">
                    <Button 
                        variant="outline" 
                        @click="closeCancelDialog"
                        :disabled="isCancelling"
                        class="flex-1"
                    >
                        Keep Order
                    </Button>
                    <Button 
                        @click="cancelOrder"
                        :disabled="isCancelling"
                        class="flex-1 bg-gradient-to-r from-red-600 to-pink-600 hover:from-red-700 hover:to-pink-700 text-white"
                    >
                        <X v-if="!isCancelling" class="h-4 w-4 mr-2" />
                        <span v-if="isCancelling">Cancelling...</span>
                        <span v-else>Cancel Order</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

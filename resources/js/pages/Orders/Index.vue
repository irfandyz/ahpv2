<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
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
    XCircle,
    ChevronDown,
    Filter,
    ChevronUp,
    Download,
    Clock3,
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
    etd_est: string;
    etd_act?: string | null;
    eta_est: string;
    eta_act?: string | null;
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
        status?: string;
        route_type?: string;
    };
    statistics?: {
        total_orders: number;
        total_sales: number;
        total_cost: number;
        delivery_order: number;
        pick_up: number;
        on_going: number;
        delivered: number;
        cancelled: number;
    };
}

const props = defineProps<Props>();
const { canManageOrders } = useRole();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Orders', href: '/orders' },
];

const search = ref(props.filters.search);
const perPage = ref(props.filters.per_page);

// Filter states
const isFilterOpen = ref(false);
const statusFilter = ref(props.filters.status || '');
const routeFilter = ref(props.filters.route_type || '');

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

const showScheduleDialog = ref(false);
const orderToEditSchedule = ref<Order | null>(null);
const scheduleForm = useForm({
    etd_est: '',
    etd_act: '',
    eta_est: '',
    eta_act: '',
    origin: '',
    destination: '',
    description: '',
});

// SLA input logic matching Create.vue
const slaTypeEst = ref<'day' | 'hour'>('day');
const slaTypeAct = ref<'day' | 'hour'>('day');
const slaDaysEst = ref<number | ''>('');
const slaTimeEst = ref<number | ''>(''); // Hours
const slaDaysAct = ref<number | ''>('');
const slaTimeAct = ref<number | ''>(''); // Hours

const showStatusDialog = ref(false);
const orderToUpdateStatus = ref<Order | null>(null);
const statusForm = useForm({
    status: '',
});

const openStatusDialog = (order: Order) => {
    orderToUpdateStatus.value = order;
    statusForm.status = order.status;
    showStatusDialog.value = true;
};

const closeStatusDialog = () => {
    showStatusDialog.value = false;
    orderToUpdateStatus.value = null;
    statusForm.clearErrors();
};

const saveStatus = () => {
    if (!orderToUpdateStatus.value) return;
    statusForm.patch(route('orders.update-status', orderToUpdateStatus.value.id), {
        preserveScroll: true,
        onSuccess: () => closeStatusDialog(),
    });
};

const pad2 = (n: number) => String(n).padStart(2, '0');

const toDateTimeLocal = (d: Date) => {
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}T${pad2(d.getHours())}:${pad2(d.getMinutes())}`;
};

const calculateEta = (etdStr: string, slaType: 'day' | 'hour', slaDays: number | '', slaTime: number | '') => {
    if (!etdStr) return '';

    const etdBase = etdStr.includes('T') ? etdStr.split('T')[0] : etdStr;
    const etdDate = new Date(`${etdBase}T00:00:00`);
    
    if (Number.isNaN(etdDate.getTime())) return '';

    if (slaType === 'day') {
        if (slaDays !== '' && slaDays !== null && slaDays >= 0) {
            const etaDate = new Date(etdDate.getTime() + Number(slaDays) * 24 * 60 * 60 * 1000);
            etaDate.setHours(0, 0, 0, 0);
            return toDateTimeLocal(etaDate);
        }
    } else {
        if (slaTime !== '' && slaTime !== null && slaTime >= 0) {
            const hours = Number(slaTime);
            if (Number.isFinite(hours)) {
                const etaDate = new Date(etdDate.getTime() + hours * 60 * 60 * 1000);
                return toDateTimeLocal(etaDate);
            }
        }
    }

    return '';
};

const recalcEtaEst = () => {
    scheduleForm.eta_est = calculateEta(scheduleForm.etd_est, slaTypeEst.value, slaDaysEst.value, slaTimeEst.value);
};

const recalcEtaAct = () => {
    scheduleForm.eta_act = calculateEta(scheduleForm.etd_act, slaTypeAct.value, slaDaysAct.value, slaTimeAct.value);
};

const getSlaPerformanceNote = (etaEst: string, etaAct: string) => {
    if (!etaEst || !etaAct) return null;
    
    const est = new Date(etaEst);
    const act = new Date(etaAct);
    
    if (Number.isNaN(est.getTime()) || Number.isNaN(act.getTime())) return null;
    
    const diffMs = act.getTime() - est.getTime();
    const absDiffMs = Math.abs(diffMs);
    
    if (absDiffMs < 60000) return { text: 'On Time', color: 'text-green-600' }; // Within 1 minute

    const diffDays = Math.floor(absDiffMs / (24 * 60 * 60 * 1000));
    const diffHours = Math.floor((absDiffMs % (24 * 60 * 60 * 1000)) / (60 * 60 * 1000));
    const diffMins = Math.round(((absDiffMs % (24 * 60 * 60 * 1000)) % (60 * 60 * 1000)) / (60 * 1000));

    let durationText = '';
    if (diffDays > 0) {
        durationText = `${diffDays}d ${diffHours}h`;
    } else if (diffHours > 0) {
        durationText = `${diffHours}h ${diffMins}m`;
    } else {
        durationText = `${diffMins}m`;
    }

    if (diffMs < 0) {
        return { text: `Earlier by ${durationText}`, color: 'text-blue-600' };
    } else {
        return { text: `Delayed by ${durationText}`, color: 'text-red-600' };
    }
};

watch([() => scheduleForm.etd_est, slaTypeEst, slaDaysEst, slaTimeEst], recalcEtaEst);
watch([() => scheduleForm.etd_act, slaTypeAct, slaDaysAct, slaTimeAct], recalcEtaAct);

// Analysis computed properties - Use statistics from backend if available
const totalOrders = computed(() => props.statistics?.total_orders || props.orders.total);

// Calculate status counts from backend statistics or fallback to paginated data
const deliveryOrderCount = computed(() => props.statistics?.delivery_order || props.orders.data.filter(order => order.status === 'delivery_order').length);
const pickUpCount = computed(() => props.statistics?.pick_up || props.orders.data.filter(order => order.status === 'pick_up').length);
const onGoingCount = computed(() => props.statistics?.on_going || props.orders.data.filter(order => order.status === 'on_going').length);
const deliveredOrders = computed(() => props.statistics?.delivered || props.orders.data.filter(order => order.status === 'delivered').length);
const cancelledOrders = computed(() => props.statistics?.cancelled || props.orders.data.filter(order => order.status === 'cancelled').length);

// Calculate status percentages
const deliveryOrderPercentage = computed(() => totalOrders.value > 0 ? ((deliveryOrderCount.value / totalOrders.value) * 100).toFixed(1) : '0.0');
const pickUpPercentage = computed(() => totalOrders.value > 0 ? ((pickUpCount.value / totalOrders.value) * 100).toFixed(1) : '0.0');
const onGoingPercentage = computed(() => totalOrders.value > 0 ? ((onGoingCount.value / totalOrders.value) * 100).toFixed(1) : '0.0');
const deliveredPercentage = computed(() => totalOrders.value > 0 ? ((deliveredOrders.value / totalOrders.value) * 100).toFixed(1) : '0.0');
const cancelledPercentage = computed(() => totalOrders.value > 0 ? ((cancelledOrders.value / totalOrders.value) * 100).toFixed(1) : '0.0');

// Calculate total sales and cost from backend statistics or fallback to paginated data
const totalSales = computed(() => {
    if (props.statistics?.total_sales) return props.statistics.total_sales;
    return props.orders.data.reduce((total, order) => total + (order.sales_amount || 0), 0);
});

const totalCost = computed(() => {
    if (props.statistics?.total_cost) return props.statistics.total_cost;
    return props.orders.data.reduce((total, order) => total + ((order as any).total_cost || 0), 0);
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

const toDateTimeLocalInput = (value: string | null | undefined) => {
    if (!value) return '';
    const d = String(value).replace(' ', 'T');
    return d.length >= 16 ? d.substring(0, 16) : d;
};

const formatSlaEtaDiff = (etd: string, eta: string) => {
    const etdDate = new Date(etd);
    const etaDate = new Date(eta);
    if (Number.isNaN(etdDate.getTime()) || Number.isNaN(etaDate.getTime())) return '-';

    const diffMs = etaDate.getTime() - etdDate.getTime();
    if (diffMs < 0) return '-';

    const totalMinutes = Math.round(diffMs / 60000);
    const days = Math.floor(totalMinutes / (24 * 60));
    const hours = Math.floor((totalMinutes % (24 * 60)) / 60);
    const minutes = totalMinutes % 60;

    if (days > 0) return `${days} hari ${hours} jam`;
    if (hours > 0) return `${hours} jam ${minutes} menit`;
    return `${minutes} menit`;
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
        status: statusFilter.value,
        route_type: routeFilter.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const applyFilters = () => {
    router.get(route('orders.index'), {
        search: search.value,
        per_page: perPage.value,
        status: statusFilter.value,
        route_type: routeFilter.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const clearFilters = () => {
    search.value = '';
    statusFilter.value = '';
    routeFilter.value = '';
    router.get(route('orders.index'), {
        search: '',
        per_page: perPage.value,
        status: '',
        route_type: '',
    }, {
        preserveState: true,
        replace: true,
    });
};

const exportOrders = () => {
    const params: Record<string, string | number | undefined> = {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        route_type: routeFilter.value || undefined,
        per_page: perPage.value,
    };

    // Use a normal navigation for file download
    window.location.href = route('orders.export', params);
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

const openScheduleDialog = (order: Order) => {
    orderToEditSchedule.value = order;
    
    // 1. Setup Estimates (Disabled in UI)
    const etdEstDate = order.etd_est.split(' ')[0] || order.etd_est.split('T')[0];
    scheduleForm.etd_est = etdEstDate;
    scheduleForm.eta_est = toDateTimeLocalInput(order.eta_est);

    const etdE = new Date(order.etd_est);
    const etaE = new Date(order.eta_est);
    const diffMsE = etaE.getTime() - etdE.getTime();
    const diffDaysE = diffMsE / (24 * 60 * 60 * 1000);

    if (diffDaysE >= 1 || (etdE.getHours() === 0 && etdE.getMinutes() === 0 && etaE.getHours() === 0 && etaE.getMinutes() === 0)) {
        slaTypeEst.value = 'day';
        slaDaysEst.value = Math.round(diffDaysE * 10) / 10;
        slaTimeEst.value = '';
    } else {
        slaTypeEst.value = 'hour';
        slaDaysEst.value = '';
        slaTimeEst.value = Math.round(diffMsE / (60 * 60 * 1000) * 10) / 10;
    }

    // 2. Setup Actuals
    if (order.etd_act) {
        const etdActDate = order.etd_act.split(' ')[0] || order.etd_act.split('T')[0];
        scheduleForm.etd_act = etdActDate;
        scheduleForm.eta_act = toDateTimeLocalInput(order.eta_act);

        const etdA = new Date(order.etd_act);
        const etaA = new Date(order.eta_act);
        const diffMsA = etaA.getTime() - etdA.getTime();
        const diffDaysA = diffMsA / (24 * 60 * 60 * 1000);

        if (diffDaysA >= 1 || (etdA.getHours() === 0 && etdA.getMinutes() === 0 && etaA.getHours() === 0 && etaA.getMinutes() === 0)) {
            slaTypeAct.value = 'day';
            slaDaysAct.value = Math.round(diffDaysA * 10) / 10;
            slaTimeAct.value = '';
        } else {
            slaTypeAct.value = 'hour';
            slaDaysAct.value = '';
            slaTimeAct.value = Math.round(diffMsA / (60 * 60 * 1000) * 10) / 10;
        }
    } else {
        // Defaults if no actual data
        scheduleForm.etd_act = scheduleForm.etd_est;
        slaTypeAct.value = slaTypeEst.value;
        slaDaysAct.value = slaDaysEst.value;
        slaTimeAct.value = slaTimeEst.value;
        // eta_act will be calculated by watch
    }

    scheduleForm.origin = order.origin || '';
    scheduleForm.destination = order.destination || '';
    scheduleForm.description = order.description || '';

    showScheduleDialog.value = true;
};

const closeScheduleDialog = () => {
    showScheduleDialog.value = false;
    orderToEditSchedule.value = null;
    scheduleForm.clearErrors();
};

const saveSchedule = () => {
    if (!orderToEditSchedule.value) return;
    scheduleForm.patch(route('orders.update-schedule', orderToEditSchedule.value.id), {
        preserveScroll: true,
        onSuccess: () => closeScheduleDialog(),
    });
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
                        <Link v-if="canManageOrders()" :href="route('orders.create')">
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
            <!-- Orders Analysis Cards -->
            <div class="space-y-6 -mt-12 relative z-10">
                    <!-- Summary Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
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
                            </div>
                        </div>

                        <!-- Total Sales -->
                        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                                        <Package class="h-6 w-6 text-blue-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-600 mb-1">Total Sales</div>
                                        <div class="text-xl font-bold text-blue-700">{{ formatCurrency(totalSales) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Cost -->
                        <div class="bg-gradient-to-br from-purple-50 to-violet-50 border border-purple-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-violet-100 rounded-xl flex items-center justify-center">
                                        <Package class="h-6 w-6 text-purple-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-600 mb-1">Total Cost</div>
                                        <div class="text-xl font-bold text-purple-700">{{ formatCurrency(totalCost) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Orders by Status -->
                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
                        <!-- Delivery Order -->
                        <div class="bg-gradient-to-br from-yellow-50 to-amber-50 border border-yellow-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-yellow-100 to-amber-100 rounded-lg flex items-center justify-center">
                                        <Package class="h-5 w-5 text-yellow-600" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium text-gray-600">Delivery Order</div>
                                        <div class="text-xl font-bold text-yellow-700">{{ deliveryOrderCount }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-yellow-600">{{ deliveryOrderPercentage }}%</div>
                                </div>
                            </div>
                        </div>

                        <!-- Pick Up -->
                        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                                        <Package class="h-5 w-5 text-blue-600" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium text-gray-600">Pick Up</div>
                                        <div class="text-xl font-bold text-blue-700">{{ pickUpCount }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-blue-600">{{ pickUpPercentage }}%</div>
                                </div>
                            </div>
                        </div>

                        <!-- On Going -->
                        <div class="bg-gradient-to-br from-purple-50 to-violet-50 border border-purple-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-purple-100 to-violet-100 rounded-lg flex items-center justify-center">
                                        <Package class="h-5 w-5 text-purple-600" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium text-gray-600">On Going</div>
                                        <div class="text-xl font-bold text-purple-700">{{ onGoingCount }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-purple-600">{{ onGoingPercentage }}%</div>
                                </div>
                            </div>
                        </div>

                        <!-- Delivered -->
                        <div class="bg-gradient-to-br from-green-50 to-emerald-50 border border-green-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center">
                                        <CheckCircle class="h-5 w-5 text-green-600" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium text-gray-600">Delivered</div>
                                        <div class="text-xl font-bold text-green-700">{{ deliveredOrders }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-green-600">{{ deliveredPercentage }}%</div>
                                </div>
                            </div>
                        </div>

                        <!-- Cancelled -->
                        <div class="bg-gradient-to-br from-red-50 to-rose-50 border border-red-200/50 rounded-xl p-4 shadow-sm hover:shadow-md transition-all duration-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-red-100 to-rose-100 rounded-lg flex items-center justify-center">
                                        <XCircle class="h-5 w-5 text-red-600" />
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium text-gray-600">Cancelled</div>
                                        <div class="text-xl font-bold text-red-700">{{ cancelledOrders }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-red-600">{{ cancelledPercentage }}%</div>
                                </div>
                            </div>
                        </div>
                    </div>
            </div>

            <!-- Enhanced Filters Collapse -->
            <div class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-blue-500/10 hover:shadow-2xl hover:shadow-blue-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl">
                <!-- Collapse Header -->
                <button
                    @click="isFilterOpen = !isFilterOpen"
                    class="w-full p-6 flex items-center justify-between hover:bg-gray-50/50 transition-colors"
                >
                    <div class="flex items-center space-x-3">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Filter class="h-5 w-5 text-blue-600" />
                        </div>
                        <div class="text-left">
                            <h3 class="text-lg font-semibold text-gray-800">Filters</h3>
                            <p class="text-sm text-gray-600">Filter orders by status, route, and more</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        <ChevronDown
                            :class="['h-5 w-5 text-gray-600 transition-transform duration-300', isFilterOpen ? 'transform rotate-180' : '']"
                        />
                    </div>
                </button>

                <!-- Collapse Content -->
                <div v-show="isFilterOpen" class="px-6 pb-6 border-t border-gray-200/50">
                    <div class="pt-6 space-y-6">
                        <!-- Search Box -->
                        <div>
                            <Label class="text-sm font-semibold text-gray-700 mb-2 block">Search</Label>
                            <div class="relative">
                                <Search class="absolute left-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
                                <Input
                                    v-model="search"
                                    type="text"
                                    placeholder="Search by customer, vendor, order number, industry sector, goods..."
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

                        <!-- Filters Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Status Filter -->
                            <div>
                                <Label class="text-sm font-semibold text-gray-700 mb-2 block">Status</Label>
                                <select
                                    v-model="statusFilter"
                                    class="w-full h-12 px-4 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 transition-colors duration-200 cursor-pointer text-sm font-medium text-gray-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 focus:outline-none"
                                >
                                    <option value="">All Status</option>
                                    <option value="delivery_order">Delivery Order</option>
                                    <option value="pick_up">Pick Up</option>
                                    <option value="on_going">On Going</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>

                            <!-- Route Filter -->
                            <div>
                                <Label class="text-sm font-semibold text-gray-700 mb-2 block">Route Type</Label>
                                <select
                                    v-model="routeFilter"
                                    class="w-full h-12 px-4 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 transition-colors duration-200 cursor-pointer text-sm font-medium text-gray-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 focus:outline-none"
                                >
                                    <option value="">All Routes</option>
                                    <option value="one_way">One Way</option>
                                    <option value="round_trip">PP / Round Trip</option>
                                    <option value="daily">Daily</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Actions -->
                        <div class="flex items-center justify-between pt-4 border-t border-gray-200/50">
                            <div class="flex items-center space-x-3">
                                <span class="text-sm font-semibold text-gray-700">Show:</span>
                                <select
                                    :value="perPage.toString()"
                                    @change="handlePerPageChange(($event.target as HTMLSelectElement).value)"
                                    class="w-24 h-10 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 transition-colors duration-200 cursor-pointer px-3 text-sm font-medium text-gray-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 focus:outline-none"
                                >
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                </select>
                            </div>
                            <div class="flex items-center space-x-3">
                                <Button @click="clearFilters" variant="outline" class="border-gray-300 hover:bg-gray-50">
                                    <X class="h-4 w-4 mr-2" />
                                    Clear Filters
                                </Button>
                                <Button @click="applyFilters" class="bg-blue-600 hover:bg-blue-700">
                                    <Search class="h-4 w-4 mr-2" />
                                    Apply Filters
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Orders Table -->
            <div class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-emerald-500/10 hover:shadow-2xl hover:shadow-emerald-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-emerald-100 rounded-lg">
                                <Package class="h-5 w-5 text-emerald-600" />
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800">Orders List</h2>
                                <p class="text-sm text-gray-600">Total {{ orders.total }} orders found</p>
                            </div>
                        </div>
                        <div>
                            <Button
                                @click="exportOrders"
                                variant="outline"
                                size="sm"
                                class="bg-white/70 border-emerald-200 text-emerald-700 hover:bg-white hover:border-emerald-300 flex items-center space-x-2"
                            >
                                <Download class="h-4 w-4 mr-2" />
                                <span>Export to Excel</span>
                            </Button>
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
                                        <span>Status</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    <div class="flex items-center space-x-2">
                                        <Calendar class="h-4 w-4 text-gray-500" />
                                        <span>ETD → ETA</span>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <tr v-if="orders.data.length === 0">
                                <td colspan="7" class="px-6 py-12 text-center">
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
                                    <div class="flex items-center space-x-2">
                                        <Badge 
                                            :class="[getStatusColor(order.status), 'px-3 py-1 rounded-full text-xs font-semibold shadow-sm cursor-pointer hover:scale-105 transition-all duration-300 border']"
                                            @click="openStatusDialog(order)"
                                        >
                                            {{ getStatusLabel(order.status) }}
                                        </Badge>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-br from-rose-100 to-pink-100 rounded-full flex items-center justify-center">
                                            <Calendar class="h-4 w-4 text-rose-600" />
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="text-sm font-medium text-gray-900">
                                                {{ formatDate(order.etd_est) }} → {{ formatDate(order.eta_est) }}
                                            </span>
                                            <span class="text-xs text-gray-500">
                                                {{ formatSlaEtaDiff(order.etd_est, order.eta_est) }}
                                            </span>
                                            <div v-if="order.etd_act && order.eta_act" 
                                                 :class="['text-[10px] font-bold mt-1 px-2 py-0.5 rounded-md inline-block border w-fit', 
                                                         getSlaPerformanceNote(order.eta_est, order.eta_act)?.color.replace('text-', 'border-').replace('-600', '-200'), 
                                                         getSlaPerformanceNote(order.eta_est, order.eta_act)?.color]">
                                                {{ getSlaPerformanceNote(order.eta_est, order.eta_act)?.text }}
                                            </div>
                                            <Button
                                                v-if="order.status !== 'delivered'"
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                :class="[
                                                    'mt-1 h-7 px-2 text-[11px] transition-all duration-300',
                                                    !order.etd_act 
                                                        ? 'bg-amber-50 border-amber-300 text-amber-700 hover:bg-amber-100 hover:border-amber-400' 
                                                        : 'bg-white hover:bg-gray-50 border-gray-200 text-gray-700'
                                                ]"
                                                @click="openScheduleDialog(order)"
                                            >
                                                <Clock3 class="h-3 w-3 mr-1" />
                                                {{ !order.etd_act ? 'Not Completed' : 'Edit' }}
                                            </Button>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <Link :href="route('orders.show', order.id)">
                                            <Button variant="outline" size="sm" class="bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100 hover:border-blue-300 transition-all duration-300 hover:scale-105">
                                                <Eye class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Link v-if="order.status !== 'delivered'" :href="route('orders.edit', order.id)">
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

        <!-- Schedule Dialog -->
        <Dialog :open="showScheduleDialog" @update:open="closeScheduleDialog">
            <DialogContent class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit Schedule</DialogTitle>
                    <DialogDescription>
                        Lengkapi atau edit schedule order ini.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-6 py-2">
                    <!-- Estimate Section (Disabled) -->
                    <div class="space-y-4 p-4 bg-gray-50/50 rounded-xl border border-gray-100">
                        <h4 class="text-sm font-bold text-gray-700 flex items-center">
                            <div class="w-1.5 h-4 bg-gray-400 rounded-full mr-2"></div>
                            ESTIMATE (Planning)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <Label class="text-xs text-gray-500">ETD Estimate</Label>
                                <Input v-model="scheduleForm.etd_est" type="date" disabled class="bg-gray-100/50" />
                            </div>
                            <div v-if="slaTypeEst === 'day'" class="space-y-1.5">
                                <Label class="text-xs text-gray-500">SLA Hari</Label>
                                <Input v-model="slaDaysEst" type="number" disabled class="bg-gray-100/50" />
                            </div>
                            <div v-else class="space-y-1.5">
                                <Label class="text-xs text-gray-500">SLA Jam</Label>
                                <Input v-model="slaTimeEst" type="number" disabled class="bg-gray-100/50" />
                            </div>
                            <div class="space-y-1.5">
                                <Label class="text-xs text-gray-500">ETA Estimate</Label>
                                <Input v-model="scheduleForm.eta_est" type="datetime-local" disabled class="bg-gray-100/50" />
                            </div>
                        </div>
                    </div>

                    <!-- Actual Section (Enabled) -->
                    <div class="space-y-4 p-4 bg-blue-50/30 rounded-xl border border-blue-100/50">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-blue-700 flex items-center">
                                <div class="w-1.5 h-4 bg-blue-500 rounded-full mr-2"></div>
                                ACTUAL (Execution)
                            </h4>
                            <div class="flex items-center bg-blue-100/50 p-1 rounded-lg border border-blue-200">
                                <button 
                                    @click="slaTypeAct = 'day'"
                                    :class="['px-3 py-1 text-[10px] font-bold rounded-md transition-all', slaTypeAct === 'day' ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-600 hover:bg-blue-200/50']"
                                >
                                    DAY
                                </button>
                                <button 
                                    @click="slaTypeAct = 'hour'"
                                    :class="['px-3 py-1 text-[10px] font-bold rounded-md transition-all', slaTypeAct === 'hour' ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-600 hover:bg-blue-200/50']"
                                >
                                    HOUR
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <Label for="schedule_etd_act" class="text-xs font-semibold">ETD Actual *</Label>
                                <Input id="schedule_etd_act" v-model="scheduleForm.etd_act" type="date" />
                                <p v-if="scheduleForm.errors.etd_act" class="text-[10px] text-red-600">{{ scheduleForm.errors.etd_act }}</p>
                            </div>
                            <div v-if="slaTypeAct === 'day'" class="space-y-1.5">
                                <Label for="sla_days_act" class="text-xs font-semibold">SLA Hari</Label>
                                <Input id="sla_days_act" v-model.number="slaDaysAct" type="number" min="0" step="0.1" placeholder="Hari" />
                            </div>
                            <div v-else class="space-y-1.5">
                                <Label for="sla_time_act" class="text-xs font-semibold">SLA Jam</Label>
                                <Input id="sla_time_act" v-model.number="slaTimeAct" type="number" min="0" step="0.5" placeholder="Jam" />
                            </div>
                            <div class="space-y-1.5">
                                <Label class="text-xs font-semibold text-blue-600">ETA Actual (Auto)</Label>
                                <Input v-model="scheduleForm.eta_act" type="datetime-local" disabled class="bg-blue-50/50 border-blue-200" />
                                <div v-if="getSlaPerformanceNote(scheduleForm.eta_est, scheduleForm.eta_act)" 
                                     :class="['text-[10px] font-bold mt-1 px-2 py-0.5 rounded-md inline-block bg-white border', getSlaPerformanceNote(scheduleForm.eta_est, scheduleForm.eta_act)?.color.replace('text-', 'border-').replace('-600', '-200'), getSlaPerformanceNote(scheduleForm.eta_est, scheduleForm.eta_act)?.color]">
                                    {{ getSlaPerformanceNote(scheduleForm.eta_est, scheduleForm.eta_act)?.text }}
                                </div>
                                <p v-if="scheduleForm.errors.eta_act" class="text-[10px] text-red-600">{{ scheduleForm.errors.eta_act }}</p>
                            </div>
                        </div>
                    </div>

                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="closeScheduleDialog">Batal</Button>
                    <Button type="button" :disabled="scheduleForm.processing" @click="saveSchedule">
                        {{ scheduleForm.processing ? 'Menyimpan...' : 'Simpan Schedule' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        <!-- Status Update Dialog -->
        <Dialog :open="showStatusDialog" @update:open="closeStatusDialog">
            <DialogContent class="sm:max-w-[425px] rounded-2xl p-0 overflow-hidden border-0 shadow-2xl">
                <DialogHeader class="px-6 pt-6 pb-4 bg-gradient-to-r from-slate-900 to-slate-800 text-white">
                    <DialogTitle class="text-xl font-bold flex items-center space-x-2">
                        <div class="p-2 bg-white/10 rounded-lg">
                            <Clock3 class="h-5 w-5 text-blue-400" />
                        </div>
                        <span>Update Order Status</span>
                    </DialogTitle>
                    <DialogDescription class="text-slate-300">
                        Change order status manually for {{ orderToUpdateStatus?.order_number }}
                    </DialogDescription>
                </DialogHeader>

                <div class="p-6 space-y-4">
                    <div class="space-y-2">
                        <Label for="status_select" class="text-sm font-semibold text-gray-700">Select Status</Label>
                        <select
                            id="status_select"
                            v-model="statusForm.status"
                            class="flex h-12 w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 hover:border-gray-300"
                        >
                            <option value="delivery_order">Delivery Order (DO)</option>
                            <option value="pick_up">Pick Up</option>
                            <option value="on_going">On Going</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <p v-if="statusForm.errors.status" class="text-xs text-red-600">{{ statusForm.errors.status }}</p>
                    </div>

                    <div v-if="statusForm.status === 'cancelled'" class="p-4 bg-amber-50 border border-amber-200 rounded-xl">
                        <p class="text-xs text-amber-700 leading-relaxed">
                            <strong>Note:</strong> Setting status to Cancelled manually will not trigger the cancellation fee dialog. If you need to record a cancellation fee, use the Cancel button in the actions column.
                        </p>
                    </div>
                </div>

                <DialogFooter class="p-6 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                    <Button type="button" variant="ghost" @click="closeStatusDialog" class="hover:bg-gray-200">Cancel</Button>
                    <Button type="button" :disabled="statusForm.processing" @click="saveStatus" class="bg-blue-600 hover:bg-blue-700 shadow-lg shadow-blue-500/20 px-8">
                        {{ statusForm.processing ? 'Updating...' : 'Update Status' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

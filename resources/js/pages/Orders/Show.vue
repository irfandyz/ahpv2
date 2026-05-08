<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { 
    ArrowLeft, 
    Edit, 
    Trash2, 
    Package, 
    User, 
    Building2, 
    MapPin, 
    Calendar,
    Truck,
    FileText,
    DollarSign,
    X,
    ArrowRight
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface OrderCostDetail {
    id: number;
    name: string;
    amount: number;
    description?: string;
}

interface OrderCost {
    id: number;
    moda: string;
    type_unit?: string;
    type: 'vendor' | 'fleet';
    vendor_plate_number?: string;
    vendor_driver_name?: string;
    description?: string;
    vendor?: {
        company: string;
    };
    fleet?: {
        plate_number: string;
        fleet_type?: {
            name: string;
        };
    };
    driver?: {
        name: string;
        phone: string;
        license_number: string;
    };
    order_cost_details: OrderCostDetail[];
}

interface OrderAttachment {
    id: number;
    file: string;
    original_name?: string;
    type: 'image' | 'video' | 'document';
    description?: string;
}

interface OrderChargeCanceled {
    id: number;
    name: string;
    description?: string;
    amount: number;
}

interface Order {
    id: number;
    order_number: string;
    status: string;
    payment_status?: string;
    route_type?: string;
    route_notes?: string;
    load?: string;
    load_notes?: string;
    industry_sector_notes?: string;
    sales_amount: number;
    etd_est: string;
    etd_act?: string | null;
    eta_est: string;
    eta_act?: string | null;
    origin: string;
    destination: string;
    description?: string;
    created_at: string;
    updated_at: string;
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
    order_costs: OrderCost[];
    order_attachments: OrderAttachment[];
    order_charge_canceled: OrderChargeCanceled[];
}

interface Props {
    order: Order;
}

const props = defineProps<Props>();

// Cancel dialog state
const showCancelDialog = ref(false);
const isCancelling = ref(false);
const cancelCharge = ref('');

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Orders', href: '/orders' },
    { title: props.order.order_number, href: '#' },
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
        month: 'long',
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

/** BIGINT/backend bisa dikirim sebagai string; paksa integer agar reduce tidak menjumlahkan seperti string. */
const moneyInt = (value: unknown): number => {
    if (value === null || value === undefined || value === '') return 0;
    if (typeof value === 'number') return Number.isFinite(value) ? Math.round(value) : 0;
    const n = Number(String(value).replace(/\s/g, ''));
    return Number.isFinite(n) ? Math.round(n) : 0;
};

// Cost calculation functions
const getCostTotal = (orderCost: OrderCost) => {
    return orderCost.order_cost_details.reduce((total, detail) => total + moneyInt(detail.amount), 0);
};

const getGrandTotal = () => {
    return props.order.order_costs.reduce((total, orderCost) => {
        return total + getCostTotal(orderCost);
    }, 0);
};

const getMarginAmount = () => {
    const grandTotal = getGrandTotal();
    const salesAmount = moneyInt(props.order.sales_amount);
    return salesAmount - grandTotal;
};

const getMarginPercentage = () => {
    const grandTotal = getGrandTotal();
    if (grandTotal === 0) return 0;
    const marginAmount = getMarginAmount();
    return (marginAmount / grandTotal) * 100;
};

const getFileIcon = (type: string) => {
    switch (type) {
        case 'image':
            return '🖼️';
        case 'video':
            return '🎥';
        case 'document':
            return '📄';
        default:
            return '📎';
    }
};

const formatLoad = (load: string) => {
    const loads = {
        general_cargo: 'General Cargo',
        container: 'Container',
        bulk: 'Bulk',
        liquid: 'Liquid',
        hazardous: 'Hazardous',
        oversized: 'Oversized',
        fragile: 'Fragile',
        perishable: 'Perishable',
        other: 'Other',
    };
    return loads[load as keyof typeof loads] || load;
};

const formatPaymentStatus = (status: string) => {
    const statuses = {
        pending: 'Pending',
        invoiced: 'Invoiced',
        paid: 'Paid',
        partially_paid: 'Partially Paid',
    };
    return statuses[status as keyof typeof statuses] || status;
};

const getPaymentStatusColor = (status: string) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800',
        invoiced: 'bg-blue-100 text-blue-800',
        paid: 'bg-green-100 text-green-800',
        partially_paid: 'bg-orange-100 text-orange-800',
    };
    return colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800';
};

const openCancelDialog = () => {
    cancelCharge.value = '';
    showCancelDialog.value = true;
};

const closeCancelDialog = () => {
    showCancelDialog.value = false;
    isCancelling.value = false;
    cancelCharge.value = '';
};

const cancelOrder = async () => {
    isCancelling.value = true;
    
    try {
        await router.patch(route('orders.cancel', props.order.id), {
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
    <Head :title="`${order.order_number} - Order Details`" />
    
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-900 to-blue-900">
            <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;0.05&quot;%3E%3Ccircle cx=&quot;30&quot; cy=&quot;30&quot; r=&quot;2&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
            <div class="relative px-6 py-8">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <Link :href="route('orders.index')">
                            <Button variant="outline" size="sm" class="bg-white/10 border-white/20 text-white hover:bg-white/20 backdrop-blur-sm transition-all duration-300 hover:scale-105">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back to Orders
                            </Button>
                        </Link>
                    </div>
                    <div class="text-right">
                        <h1 class="text-3xl font-bold text-white mb-2">{{ order.order_number }}</h1>
                        <div class="flex items-center justify-end space-x-2 mb-2">
                            <Badge :class="getStatusColor(order.status)" class="text-xs">
                                {{ order.status.replace('_', ' ').toUpperCase() }}
                            </Badge>
                            <Badge v-if="order.payment_status" :class="getPaymentStatusColor(order.payment_status)" class="text-xs">
                                {{ formatPaymentStatus(order.payment_status).toUpperCase() }}
                            </Badge>
                        </div>
                        <p class="text-indigo-200 text-sm">Order details and information</p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <Link v-if="order.status !== 'delivered'" :href="route('orders.edit', order.id)">
                            <Button variant="outline" size="sm" class="bg-white/10 border-white/20 text-white hover:bg-white/20 backdrop-blur-sm transition-all duration-300 hover:scale-105">
                                <Edit class="h-4 w-4 mr-2" />
                                Edit Order
                            </Button>
                        </Link>
                        <Button 
                            v-if="order.status !== 'delivery_order' && order.status !== 'delivered' && order.status !== 'cancelled'"
                            variant="outline" 
                            size="sm"
                            @click="openCancelDialog"
                            class="bg-white/10 border-white/20 text-white hover:bg-white/20 backdrop-blur-sm transition-all duration-300 hover:scale-105"
                        >
                            <X class="h-4 w-4 mr-2" />
                            Cancel Order
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-8 p-8 bg-gradient-to-br from-gray-50 via-indigo-50/30 to-blue-50/30 min-h-screen">

            <!-- Order Information -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-blue-500/10 hover:shadow-2xl hover:shadow-blue-500/20 transition-all duration-500 hover:-translate-y-1">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Package class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Order Information</span>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Complete order details and information
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6 p-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <User class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Customer</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.customer.name }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Building2 class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Consignee</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.consignee?.company || 'N/A' }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Building2 class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Industry Sector</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.industry_sector.name }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <MapPin class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Route Type</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.route_type ? order.route_type.replace('_', ' ').toUpperCase() : 'N/A' }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Package class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Goods</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.load ? formatLoad(order.load) : 'N/A' }}</p>
                        </div>
                    </div>
                    
                    <Separator />
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Calendar class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">ETD Estimate</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ formatDate(order.etd_est) }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Calendar class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">ETD Actual (ETA Pool)</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.etd_act ? formatDate(order.etd_act) : '-' }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Calendar class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">ETA Estimate (SLA)</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ formatDate(order.eta_est) }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Calendar class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">ETA Actual</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.eta_act ? formatDate(order.eta_act) : '-' }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <MapPin class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Origin</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.origin }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <MapPin class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Destination</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ order.destination }}</p>
                        </div>
                    </div>
                    
                    <div v-if="order.description" class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <FileText class="h-4 w-4 text-gray-500" />
                            <span class="text-sm font-medium">Description</span>
                        </div>
                        <p class="text-sm text-gray-600 ml-6">{{ order.description }}</p>
                    </div>
                    
                    <div v-if="order.industry_sector_notes" class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <FileText class="h-4 w-4 text-gray-500" />
                            <span class="text-sm font-medium">Industry Sector Notes</span>
                        </div>
                        <p class="text-sm text-gray-600 ml-6">{{ order.industry_sector_notes }}</p>
                    </div>
                    
                    <div v-if="order.route_notes" class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <FileText class="h-4 w-4 text-gray-500" />
                            <span class="text-sm font-medium">Route Notes</span>
                        </div>
                        <p class="text-sm text-gray-600 ml-6">{{ order.route_notes }}</p>
                    </div>
                    
                            <div v-if="order.load_notes" class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <FileText class="h-4 w-4 text-gray-500" />
                                    <span class="text-sm font-medium">Goods Notes</span>
                        </div>
                        <p class="text-sm text-gray-600 ml-6">{{ order.load_notes }}</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Order Costs -->
            <Card v-if="order.order_costs.length > 0" class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-emerald-500/10 hover:shadow-2xl hover:shadow-emerald-500/20 transition-all duration-500 hover:-translate-y-1">
                <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-emerald-100 rounded-lg">
                            <DollarSign class="h-5 w-5 text-emerald-600" />
                        </div>
                        <span>Order Costs</span>
                        <Badge variant="secondary" class="ml-2 bg-emerald-100 text-emerald-700">{{ order.order_costs.length }}</Badge>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Cost breakdown for this order
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="space-y-6">
                        <div 
                            v-for="(orderCost, index) in order.order_costs" 
                            :key="orderCost.id"
                            class="bg-white/60 backdrop-blur-sm border border-emerald-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1"
                        >
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full flex items-center justify-center">
                                        <span class="text-sm font-semibold text-emerald-600">{{ index + 1 }}</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <Truck class="h-5 w-5 text-emerald-500" />
                                        <span class="font-semibold text-gray-900">{{ orderCost.moda }}</span>
                                        <Badge variant="outline" class="bg-emerald-50 border-emerald-200 text-emerald-700">{{ orderCost.type }}</Badge>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div v-if="orderCost.vendor" class="p-3 bg-purple-50 border border-purple-200/50 rounded-lg">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <Building2 class="h-4 w-4 text-purple-500" />
                                        <span class="text-sm font-medium text-gray-700">Vendor</span>
                                    </div>
                                    <p class="text-sm text-gray-900">{{ orderCost.vendor.company }}</p>
                                </div>

                                <div v-if="orderCost.type === 'vendor' && orderCost.vendor_plate_number" class="p-3 bg-indigo-50 border border-indigo-200/50 rounded-lg">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <Truck class="h-4 w-4 text-indigo-500" />
                                        <span class="text-sm font-medium text-gray-700">Plate Number</span>
                                    </div>
                                    <p class="text-sm text-gray-900">{{ orderCost.vendor_plate_number }}</p>
                                </div>

                                <div v-if="orderCost.type === 'vendor' && orderCost.vendor_driver_name" class="p-3 bg-blue-50 border border-blue-200/50 rounded-lg">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <User class="h-4 w-4 text-blue-500" />
                                        <span class="text-sm font-medium text-gray-700">Driver (Vendor)</span>
                                    </div>
                                    <p class="text-sm text-gray-900">{{ orderCost.vendor_driver_name }}</p>
                                </div>
                                
                                <div v-if="orderCost.fleet" class="p-3 bg-orange-50 border border-orange-200/50 rounded-lg">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <Truck class="h-4 w-4 text-orange-500" />
                                        <span class="text-sm font-medium text-gray-700">Fleet</span>
                                    </div>
                                    <p class="text-sm text-gray-900">{{ orderCost.fleet.plate_number }} ({{ orderCost.fleet.fleet_type.name }})</p>
                                </div>

                                <div v-if="orderCost.type === 'fleet' && orderCost.type_unit" class="p-3 bg-emerald-50 border border-emerald-200/50 rounded-lg">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <Package class="h-4 w-4 text-emerald-500" />
                                        <span class="text-sm font-medium text-gray-700">Type Unit</span>
                                    </div>
                                    <p class="text-sm text-gray-900">{{ orderCost.type_unit }}</p>
                                </div>
                                
                                <div v-if="orderCost.driver" class="p-3 bg-blue-50 border border-blue-200/50 rounded-lg">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <User class="h-4 w-4 text-blue-500" />
                                        <span class="text-sm font-medium text-gray-700">Driver</span>
                                    </div>
                                    <p class="text-sm text-gray-900">{{ orderCost.driver.name }} ({{ orderCost.driver.license_number }})</p>
                                    <p class="text-xs text-gray-600">{{ orderCost.driver.phone }}</p>
                                </div>
                            </div>
                            
                            <div v-if="orderCost.description" class="mb-4 p-3 bg-gray-50 border border-gray-200/50 rounded-lg">
                                <div class="flex items-center space-x-2 mb-1">
                                    <FileText class="h-4 w-4 text-gray-500" />
                                    <span class="text-sm font-medium text-gray-700">Description</span>
                                </div>
                                <p class="text-sm text-gray-900">{{ orderCost.description }}</p>
                            </div>
                            
                            <div v-if="orderCost.order_cost_details.length > 0" class="border-t border-emerald-200/50 pt-4">
                                <h4 class="text-sm font-semibold text-gray-800 mb-3 flex items-center">
                                    <FileText class="h-4 w-4 mr-2 text-emerald-500" />
                                    Cost Details
                                </h4>
                                <div class="space-y-2">
                                    <div 
                                        v-for="detail in orderCost.order_cost_details" 
                                        :key="detail.id"
                                        class="flex justify-between items-center p-3 bg-white/50 rounded-lg border border-emerald-100/50"
                                    >
                                        <span class="text-sm text-gray-700">{{ detail.name }}</span>
                                        <span class="font-semibold text-emerald-600">{{ formatCurrency(moneyInt(detail.amount)) }}</span>
                                    </div>
                                </div>
                                
                                <!-- Cost Total -->
                                <div class="border-t border-emerald-200/50 pt-3 mt-4">
                                    <div class="bg-gradient-to-r from-emerald-50/50 to-teal-50/50 rounded-lg p-4">
                                        <div class="flex justify-between items-center">
                                            <span class="font-semibold text-gray-700 flex items-center">
                                                <DollarSign class="h-4 w-4 mr-2 text-emerald-500" />
                                                Total Cost:
                                            </span>
                                            <span class="text-xl font-bold bg-gradient-to-r from-emerald-600 to-teal-600 bg-clip-text text-transparent">
                                                {{ formatCurrency(getCostTotal(orderCost)) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Grand Total -->
                    <div class="border-t border-emerald-200/50 pt-8 mt-8">
                        <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/50 rounded-xl p-6 shadow-lg">
                            <div class="flex justify-between items-center">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full flex items-center justify-center">
                                        <DollarSign class="h-6 w-6 text-emerald-600" />
                                    </div>
                                    <div>
                                        <span class="text-xl font-bold text-gray-900">Grand Total</span>
                                        <p class="text-sm text-gray-600">
                                            Total dari {{ order.order_costs.length }} cost(s)
                                        </p>
                                    </div>
                                </div>
                                <span class="text-3xl font-bold bg-gradient-to-r from-emerald-600 to-teal-600 bg-clip-text text-transparent">
                                    {{ formatCurrency(getGrandTotal()) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Sales Information -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-blue-500/10 hover:shadow-2xl hover:shadow-blue-500/20 transition-all duration-500 hover:-translate-y-1">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <DollarSign class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Sales Information</span>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Sales amount and profitability analysis
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6 p-8">
                    <!-- Sales Amount Display -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/30 rounded-xl p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                                    <DollarSign class="h-6 w-6 text-blue-600" />
                                </div>
                                <div>
                                    <span class="text-xl font-bold text-gray-900">Sales Amount</span>
                                    <p class="text-sm text-gray-600">Total revenue for this order</p>
                                </div>
                            </div>
                            <span class="text-3xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                                {{ formatCurrency(moneyInt(order.sales_amount)) }}
                            </span>
                        </div>
                    </div>

                    <!-- Profitability Analysis -->
                    <div v-if="order.order_costs.length > 0 && getGrandTotal() > 0" class="space-y-4">
                        <div class="flex items-center space-x-2 mb-4">
                            <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                                <DollarSign class="h-4 w-4 text-white" />
                            </div>
                            <h3 class="text-lg font-bold text-gray-800">Profitability Analysis</h3>
                        </div>
                        
                        <div class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 border border-blue-200/30 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all duration-300">
                            <!-- Main Analysis Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                                <!-- Cost Total -->
                                <div class="text-center p-4 bg-white/60 backdrop-blur-sm rounded-xl border border-emerald-200/50 shadow-sm hover:shadow-md transition-all duration-200">
                                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                        <DollarSign class="h-6 w-6 text-emerald-600" />
                                    </div>
                                    <div class="text-sm font-medium text-gray-600 mb-1">Total Cost</div>
                                    <div class="text-xl font-bold text-emerald-700">{{ formatCurrency(getGrandTotal()) }}</div>
                                </div>
                                
                                <!-- Sales Amount -->
                                <div class="text-center p-4 bg-white/60 backdrop-blur-sm rounded-xl border border-blue-200/50 shadow-sm hover:shadow-md transition-all duration-200">
                                    <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                        <DollarSign class="h-6 w-6 text-blue-600" />
                                    </div>
                                    <div class="text-sm font-medium text-gray-600 mb-1">Sales Amount</div>
                                    <div class="text-xl font-bold text-blue-700">{{ formatCurrency(moneyInt(order.sales_amount)) }}</div>
                                </div>
                                
                                <!-- Margin Percentage -->
                                <div class="text-center p-4 bg-white/60 backdrop-blur-sm rounded-xl border shadow-sm hover:shadow-md transition-all duration-200" 
                                     :class="getMarginPercentage() >= 0 ? 'border-green-200/50' : 'border-red-200/50'">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center mx-auto mb-3"
                                         :class="getMarginPercentage() >= 0 ? 'bg-gradient-to-br from-green-100 to-emerald-100' : 'bg-gradient-to-br from-red-100 to-pink-100'">
                                        <span class="text-lg font-bold" :class="getMarginPercentage() >= 0 ? 'text-green-600' : 'text-red-600'">
                                            {{ getMarginPercentage() >= 0 ? '+' : '' }}{{ getMarginPercentage().toFixed(1) }}%
                                        </span>
                                    </div>
                                    <div class="text-sm font-medium text-gray-600 mb-1">Margin</div>
                                    <div class="text-lg font-bold" :class="getMarginPercentage() >= 0 ? 'text-green-700' : 'text-red-700'">
                                        {{ getMarginPercentage() >= 0 ? 'Profit' : 'Loss' }}
                                    </div>
                                </div>
                                
                                <!-- Difference Amount -->
                                <div class="text-center p-4 bg-white/60 backdrop-blur-sm rounded-xl border shadow-sm hover:shadow-md transition-all duration-200"
                                     :class="getMarginAmount() >= 0 ? 'border-green-200/50' : 'border-red-200/50'">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center mx-auto mb-3"
                                         :class="getMarginAmount() >= 0 ? 'bg-gradient-to-br from-green-100 to-emerald-100' : 'bg-gradient-to-br from-red-100 to-pink-100'">
                                        <span class="text-lg font-bold" :class="getMarginAmount() >= 0 ? 'text-green-600' : 'text-red-600'">
                                            {{ getMarginAmount() >= 0 ? '+' : '' }}
                                        </span>
                                    </div>
                                    <div class="text-sm font-medium text-gray-600 mb-1">Difference</div>
                                    <div class="text-lg font-bold" :class="getMarginAmount() >= 0 ? 'text-green-700' : 'text-red-700'">
                                        {{ formatCurrency(getMarginAmount()) }}
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Summary Card -->
                            <div class="bg-gradient-to-r from-slate-100 to-blue-100 border border-blue-200/30 rounded-xl p-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                                             :class="getMarginAmount() >= 0 ? 'bg-green-500' : 'bg-red-500'">
                                            <span class="text-white font-bold text-sm">
                                                {{ getMarginAmount() >= 0 ? '✓' : '⚠' }}
                                            </span>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-700">
                                                {{ getMarginAmount() >= 0 ? 'Profitable Order' : 'Loss Order' }}
                                            </div>
                                            <div class="text-xs text-gray-600">
                                                {{ getMarginAmount() >= 0 ? 'This order generated profit' : 'This order resulted in a loss' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-lg font-bold" :class="getMarginAmount() >= 0 ? 'text-green-700' : 'text-red-700'">
                                            {{ formatCurrency(Math.abs(getMarginAmount())) }}
                                        </div>
                                        <div class="text-xs text-gray-600">
                                            {{ getMarginAmount() >= 0 ? 'Net Profit' : 'Net Loss' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Order Attachments -->
            <Card v-if="order.order_attachments.length > 0" class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-rose-500/10 hover:shadow-2xl hover:shadow-rose-500/20 transition-all duration-500 hover:-translate-y-1">
                <CardHeader class="bg-gradient-to-r from-rose-50 to-pink-50 border-b border-rose-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-rose-100 rounded-lg">
                            <FileText class="h-5 w-5 text-rose-600" />
                        </div>
                        <span>Attachments</span>
                        <Badge variant="secondary" class="ml-2 bg-rose-100 text-rose-700">{{ order.order_attachments.length }}</Badge>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Files attached to this order
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div 
                            v-for="(attachment, index) in order.order_attachments" 
                            :key="attachment.id"
                            class="bg-white/60 backdrop-blur-sm border border-rose-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1"
                        >
                            <div class="flex items-center space-x-3 mb-4">
                                <div class="w-10 h-10 bg-gradient-to-br from-rose-100 to-pink-100 rounded-full flex items-center justify-center">
                                    <span class="text-lg">{{ getFileIcon(attachment.type) }}</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-semibold text-gray-900 text-sm truncate">{{ attachment.original_name || attachment.file }}</h4>
                                    <p class="text-xs text-gray-500">Type: {{ attachment.type }}</p>
                                </div>
                            </div>
                            <div v-if="attachment.description" class="p-3 bg-gray-50 border border-gray-200/50 rounded-lg">
                                <p class="text-xs text-gray-600">{{ attachment.description }}</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Order Charge Canceled -->
            <Card v-if="order.order_charge_canceled.length > 0" class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-red-500/10 hover:shadow-2xl hover:shadow-red-500/20 transition-all duration-500 hover:-translate-y-1">
                <CardHeader class="bg-gradient-to-r from-red-50 to-rose-50 border-b border-red-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <DollarSign class="h-5 w-5 text-red-600" />
                        </div>
                        <span>Cancellation Charges</span>
                        <Badge variant="secondary" class="ml-2 bg-red-100 text-red-700">{{ order.order_charge_canceled.length }}</Badge>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Charges applied for order cancellation
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="space-y-4">
                        <div 
                            v-for="(charge, index) in order.order_charge_canceled" 
                            :key="charge.id"
                            class="bg-white/60 backdrop-blur-sm border border-red-200/50 rounded-xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-gradient-to-br from-red-100 to-rose-100 rounded-full flex items-center justify-center">
                                        <span class="text-sm font-semibold text-red-600">{{ index + 1 }}</span>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-gray-900">{{ charge.name }}</h4>
                                        <p v-if="charge.description" class="text-sm text-gray-600 mt-1">{{ charge.description }}</p>
                                    </div>
                                </div>
                                <div class="text-2xl font-bold bg-gradient-to-r from-red-600 to-rose-600 bg-clip-text text-transparent">
                                    {{ formatCurrency(charge.amount) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
        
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
                
                <div class="py-4">
                    <div class="bg-gradient-to-r from-red-50 to-pink-50 border border-red-200/50 rounded-xl p-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-red-100 to-pink-100 rounded-full flex items-center justify-center">
                                <Package class="h-6 w-6 text-red-600" />
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900">{{ order.order_number }}</h4>
                                <p class="text-sm text-gray-600">{{ order.customer.name }}</p>
                                <p class="text-xs text-gray-500">{{ order.origin }} → {{ order.destination }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-4 bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200/50 rounded-xl">
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-gradient-to-br from-yellow-100 to-orange-100 rounded-full flex items-center justify-center">
                                <span class="text-sm font-semibold text-yellow-700">{{ order.status.charAt(0).toUpperCase() }}</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700">Current Status: {{ order.status.replace('_', ' ').toUpperCase() }}</p>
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

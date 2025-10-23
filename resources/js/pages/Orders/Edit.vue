<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { 
    ArrowLeft, 
    Save, 
    Package,
    User,
    Building2,
    DollarSign
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Customer {
    id: number;
    name: string;
    address: string;
    city: string;
    phone: string;
    email: string;
    pic_name: string;
    pic_phone: string;
}

interface Consignee {
    id: number;
    company: string;
    address: string;
    city: string;
    phone: string;
    email: string;
    pic: string;
    title_pic: string;
}

interface IndustrySector {
    id: number;
    name: string;
}

interface OrderCost {
    id?: number;
    cost_name: string;
    amount: number;
    order_cost_details: OrderCostDetail[];
}

interface OrderCostDetail {
    id?: number;
    detail_name: string;
    amount: number;
}

interface Order {
    id: number;
    order_number: string;
    customer_id: number;
    consignee_id: number | null;
    industry_sector_id: number;
    industry_sector_notes: string | null;
    route_type: string;
    route_notes: string | null;
    load: string;
    load_notes: string | null;
    sales_amount: number;
    status: string;
    payment_status: string;
    etd: string;
    eta: string;
    origin: string;
    destination: string;
    distance: number;
    description: string | null;
    created_by: number;
    order_costs: OrderCost[];
}

interface Props {
    order: Order;
    customers: Customer[];
    consignees: Consignee[];
    industrySectors: IndustrySector[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Orders', href: '/orders' },
    { title: props.order.order_number, href: `/orders/${props.order.id}` },
    { title: 'Edit', href: '#' },
];

const form = useForm({
    order_number: props.order.order_number,
    customer_id: props.order.customer_id.toString(),
    consignee_id: props.order.consignee_id?.toString() || '',
    industry_sector_id: props.order.industry_sector_id.toString(),
    industry_sector_notes: props.order.industry_sector_notes || '',
    route_type: props.order.route_type,
    route_notes: props.order.route_notes || '',
    load: props.order.load,
    load_notes: props.order.load_notes || '',
    sales_amount: props.order.sales_amount,
    etd: props.order.etd,
    eta: props.order.eta,
    origin: props.order.origin,
    destination: props.order.destination,
    distance: props.order.distance,
    description: props.order.description || '',
});

const routeTypeOptions = [
    { value: 'one_way', label: 'One Way' },
    { value: 'round_trip', label: 'Round Trip (PP)' },
    { value: 'daily', label: 'Daily' },
];

// Computed properties for selected entities
const selectedCustomer = computed(() => {
    if (!form.customer_id) return null;
    return props.customers.find(customer => customer.id === parseInt(form.customer_id));
});

const selectedConsignee = computed(() => {
    if (!form.consignee_id) return null;
    return props.consignees.find(consignee => consignee.id === parseInt(form.consignee_id));
});

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

// Cost calculation functions
const getCostTotal = (orderCost: OrderCost) => {
    const detailsTotal = orderCost.order_cost_details.reduce((sum, detail) => sum + detail.amount, 0);
    return orderCost.amount + detailsTotal;
};

const getGrandTotal = () => {
    return props.order.order_costs.reduce((sum, orderCost) => sum + getCostTotal(orderCost), 0);
};

const getMarginAmount = () => {
    const grandTotal = getGrandTotal();
    const salesAmount = form.sales_amount || 0;
    return salesAmount - grandTotal;
};

const getMarginPercentage = () => {
    const grandTotal = getGrandTotal();
    if (grandTotal === 0) return 0;
    const marginAmount = getMarginAmount();
    return (marginAmount / grandTotal) * 100;
};

const submit = () => {
    form.put(`/orders/${props.order.id}`);
};
</script>

<template>
    <Head title="Edit Order" />
    
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
            <!-- Header Section -->
            <div class="relative overflow-hidden bg-gradient-to-r from-slate-900 via-blue-900 to-indigo-900">
                <div class="absolute inset-0 bg-black/20"></div>
                <div class="relative px-6 py-12">
                    <div class="flex items-center space-x-4 mb-6">
                        <Link :href="route('orders.show', order.id)">
                            <Button variant="outline" size="sm" class="bg-white/10 border-white/20 text-white hover:bg-white/20 backdrop-blur-sm">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back to Order
                            </Button>
                        </Link>
                    </div>
                    <div class="max-w-4xl">
                        <h1 class="text-4xl font-bold text-white mb-3">Edit Order</h1>
                        <p class="text-xl text-blue-100">Update order details and information</p>
                    </div>
                </div>
                <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-blue-400/20 to-purple-600/20 rounded-full blur-3xl"></div>
                <div class="absolute bottom-0 left-0 w-48 h-48 bg-gradient-to-tr from-indigo-400/20 to-pink-600/20 rounded-full blur-3xl"></div>
            </div>

            <!-- Main Content -->
            <div class="relative -mt-8 px-6 pb-12">
                <div class="max-w-6xl mx-auto">
                    <form @submit.prevent="submit" class="space-y-8">
                        <!-- Basic Information -->
                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/20 p-8">
                            <div class="flex items-center space-x-3 mb-6">
                                <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center">
                                    <Package class="h-6 w-6 text-white" />
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-900">Basic Information</h2>
                                    <p class="text-gray-600">Enter the essential details for your order</p>
                                </div>
                            </div>
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                                    <div class="space-y-3">
                                        <Label for="order_number" class="text-sm font-semibold text-gray-700">Order Number</Label>
                                        <div class="flex space-x-3">
                                            <div class="flex-1">
                                                <Input
                                                    id="order_number"
                                                    v-model="form.order_number"
                                                    type="text"
                                                    placeholder="Order number"
                                                    class="h-12 bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl"
                                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.order_number }"
                                                />
                                            </div>
                                        </div>
                                        <p v-if="form.errors.order_number" class="text-sm text-red-600 flex items-center">
                                            <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                            {{ form.errors.order_number }}
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <Label for="description" class="text-sm font-semibold text-gray-700">Description</Label>
                                    <Textarea
                                        id="description"
                                        v-model="form.description"
                                        placeholder="Enter order description..."
                                        :rows="3"
                                        class="bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl resize-none"
                                        :class="form.errors.description ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20' : ''"
                                    />
                                    <p v-if="form.errors.description" class="text-sm text-red-600 flex items-center">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ form.errors.description }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Customer & Consignee Information -->
                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/20 p-8">
                            <div class="flex items-center space-x-3 mb-6">
                                <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center">
                                    <User class="h-6 w-6 text-white" />
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-900">Customer & Consignee</h2>
                                    <p class="text-gray-600">Select your business partners for this order</p>
                                </div>
                            </div>
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-3">
                                        <Label for="customer_id" class="text-sm font-semibold text-gray-700">Customer *</Label>
                                        <select
                                            id="customer_id"
                                            v-model="form.customer_id"
                                            class="flex h-12 w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm focus:border-blue-500 focus:ring-blue-500/20 focus:outline-none transition-all duration-200"
                                            :class="form.errors.customer_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20' : ''"
                                        >
                                            <option value="">Select customer</option>
                                            <option 
                                                v-for="customer in customers" 
                                                :key="customer.id" 
                                                :value="customer.id.toString()"
                                            >
                                                {{ customer.name }}
                                            </option>
                                        </select>
                                        <p v-if="form.errors.customer_id" class="text-sm text-red-600 flex items-center">
                                            <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                            {{ form.errors.customer_id }}
                                        </p>
                                
                                        <!-- Customer Information Summary -->
                                        <div v-if="selectedCustomer" class="mt-4 p-5 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/50 rounded-xl shadow-sm">
                                            <div class="flex items-start space-x-4">
                                                <div class="flex-shrink-0">
                                                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                                                        <User class="h-5 w-5 text-white" />
                                                    </div>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <h4 class="text-sm font-bold text-gray-900 mb-2">{{ selectedCustomer.name }}</h4>
                                                    <div class="space-y-2">
                                                        <p class="text-xs text-gray-600 flex items-center">
                                                            <Building2 class="h-3 w-3 mr-2 text-blue-500" />
                                                            {{ selectedCustomer.address }}, {{ selectedCustomer.city }}
                                                        </p>
                                                        <p class="text-xs text-gray-600 flex items-center">
                                                            <User class="h-3 w-3 mr-2 text-blue-500" />
                                                            {{ selectedCustomer.pic_name }} ({{ selectedCustomer.pic_phone }})
                                                        </p>
                                                        <p class="text-xs text-gray-600 flex items-center">
                                                            <DollarSign class="h-3 w-3 mr-2 text-blue-500" />
                                                            {{ selectedCustomer.phone }} • {{ selectedCustomer.email }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="space-y-3">
                                        <Label for="consignee_id" class="text-sm font-semibold text-gray-700">Consignee</Label>
                                        <select
                                            id="consignee_id"
                                            v-model="form.consignee_id"
                                            class="flex h-12 w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm focus:border-blue-500 focus:ring-blue-500/20 focus:outline-none transition-all duration-200"
                                            :class="form.errors.consignee_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20' : ''"
                                        >
                                            <option value="">No Consignee</option>
                                            <option 
                                                v-for="consignee in consignees" 
                                                :key="consignee.id" 
                                                :value="consignee.id.toString()"
                                            >
                                                {{ consignee.company }}
                                            </option>
                                        </select>
                                        <p v-if="form.errors.consignee_id" class="text-sm text-red-600 flex items-center">
                                            <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                            {{ form.errors.consignee_id }}
                                        </p>
                                
                                        <!-- Consignee Information Summary -->
                                        <div v-if="selectedConsignee" class="mt-4 p-5 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/50 rounded-xl shadow-sm">
                                            <div class="flex items-start space-x-4">
                                                <div class="flex-shrink-0">
                                                    <div class="w-10 h-10 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center shadow-lg">
                                                        <Building2 class="h-5 w-5 text-white" />
                                                    </div>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <h4 class="text-sm font-bold text-gray-900 mb-2">{{ selectedConsignee.company }}</h4>
                                                    <div class="space-y-2">
                                                        <p class="text-xs text-gray-600 flex items-center">
                                                            <Building2 class="h-3 w-3 mr-2 text-emerald-500" />
                                                            {{ selectedConsignee.address }}, {{ selectedConsignee.city }}
                                                        </p>
                                                        <p class="text-xs text-gray-600 flex items-center">
                                                            <User class="h-3 w-3 mr-2 text-emerald-500" />
                                                            {{ selectedConsignee.pic }} ({{ selectedConsignee.title_pic }})
                                                        </p>
                                                        <p class="text-xs text-gray-600 flex items-center">
                                                            <DollarSign class="h-3 w-3 mr-2 text-emerald-500" />
                                                            {{ selectedConsignee.phone }} • {{ selectedConsignee.email }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sales Information -->
                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/20 p-8">
                            <div class="flex items-center space-x-3 mb-6">
                                <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center">
                                    <DollarSign class="h-6 w-6 text-white" />
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-900">Sales Information</h2>
                                    <p class="text-gray-600">Set the sales amount for this order</p>
                                </div>
                            </div>
                            <div class="space-y-6">
                                <!-- Sales Amount Input -->
                                <div class="space-y-4">
                                    <div class="space-y-3">
                                        <Label for="sales_amount" class="text-sm font-semibold text-gray-700 flex items-center">
                                            <DollarSign class="h-4 w-4 mr-2 text-blue-500" />
                                            Sales Amount *
                                        </Label>
                                        <Input
                                            id="sales_amount"
                                            v-model.number="form.sales_amount"
                                            type="number"
                                            min="0"
                                            placeholder="Enter sales amount"
                                            class="h-12 bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl"
                                            :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.sales_amount }"
                                        />
                                        <p v-if="form.errors.sales_amount" class="text-sm text-red-600 flex items-center">
                                            <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                            {{ form.errors.sales_amount }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Markup/Markdown Percentage -->
                                <div v-if="order.order_costs.length > 0 && getGrandTotal() > 0" class="space-y-4">
                                    <div class="flex items-center space-x-2 mb-4">
                                        <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                                            <DollarSign class="h-4 w-4 text-white" />
                                        </div>
                                        <Label class="text-lg font-bold text-gray-800">Profitability Analysis</Label>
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
                                                <div class="text-xl font-bold text-blue-700">{{ formatCurrency(form.sales_amount || 0) }}</div>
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
                                                            {{ getMarginAmount() >= 0 ? 'This order will generate profit' : 'This order will result in a loss' }}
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
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/20 p-8">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-600">
                                    <span class="font-medium">Ready to update your order?</span>
                                    <p class="text-xs mt-1">Review all information before submitting</p>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <Link :href="route('orders.show', order.id)">
                                        <Button type="button" variant="outline" class="h-12 px-8 bg-white/50 border-gray-200 hover:bg-gray-50 rounded-xl transition-all duration-200">
                                            Cancel
                                        </Button>
                                    </Link>
                                    <Button type="submit" :disabled="form.processing" class="h-12 px-8 bg-gradient-to-r from-blue-500 to-indigo-600 text-white border-0 hover:from-blue-600 hover:to-indigo-700 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 disabled:opacity-50">
                                        <Save class="h-4 w-4 mr-2" />
                                        {{ form.processing ? 'Updating...' : 'Update Order' }}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
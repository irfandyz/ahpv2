<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import { 
    ArrowLeft,
    ArrowRight,
    ShoppingCart,
    Building2,
    Calendar,
    DollarSign,
    CheckCircle,
    Package,
    MapPin,
    Phone,
    Mail,
    User
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface OrderCostDetail {
    name: string;
    amount: number;
    description: string;
}

interface OrderCost {
    id: number;
    moda: string;
    type_unit: string;
    type: string;
    vendor_id?: number;
    fleet_id?: number;
    driver_id?: number;
    description: string;
    order_cost_details: OrderCostDetail[];
}

interface Order {
    id: number;
    order_number: string;
    sales_amount: number;
    etd: string;
    eta: string;
    origin: string;
    destination: string;
    load: string;
    customer: {
        name: string;
    };
    consignee?: {
        company: string;
    };
    industry_sector: {
        name: string;
    };
    order_costs: OrderCost[];
}

interface Customer {
    id: number;
    name: string;
    code?: string;
    phone?: string;
    email?: string;
    address?: string;
    pic_name?: string;
    due_date?: number;
}

interface Props {
    customer: Customer;
    orders: Order[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Invoices', href: '/invoices' },
    { title: 'Create Invoice', href: '/invoices/create-step1' },
    { title: 'Select Orders', href: '/invoices/create-step2' },
];

const selectedOrderIds = ref<number[]>([]);

const selectOrder = (orderId: number) => {
    const index = selectedOrderIds.value.indexOf(orderId);
    if (index > -1) {
        selectedOrderIds.value.splice(index, 1);
    } else {
        selectedOrderIds.value.push(orderId);
    }
};

const selectAllOrders = () => {
    if (selectedOrderIds.value.length === props.orders.length) {
        selectedOrderIds.value = [];
    } else {
        selectedOrderIds.value = props.orders.map(order => order.id);
    }
};

const proceedToStep3 = () => {
    if (selectedOrderIds.value.length > 0) {
        router.get(route('invoices.create-step3'), {
            customer_id: props.customer.id,
            order_ids: selectedOrderIds.value
        });
    }
};

const goBackToStep1 = () => {
    router.get(route('invoices.create-step1'));
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

const totalSelectedAmount = computed(() => {
    return props.orders
        .filter(order => selectedOrderIds.value.includes(order.id))
        .reduce((total, order) => total + order.sales_amount, 0);
});

const isAllSelected = computed(() => {
    return selectedOrderIds.value.length === props.orders.length && props.orders.length > 0;
});

const isIndeterminate = computed(() => {
    return selectedOrderIds.value.length > 0 && selectedOrderIds.value.length < props.orders.length;
});

const customerInfoItems = computed(() => {
    return [
        { label: 'Customer ID', value: props.customer.id?.toString(), icon: User },
        { label: 'Customer Code', value: props.customer.code, icon: Building2 },
        { label: 'PIC', value: props.customer.pic_name, icon: User },
        { label: 'Phone', value: props.customer.phone, icon: Phone },
        { label: 'Email', value: props.customer.email, icon: Mail },
        { label: 'Address', value: props.customer.address, icon: MapPin },
        { label: 'TOP (Days)', value: props.customer.due_date?.toString(), icon: Calendar },
    ].filter((item) => item.value);
});
</script>

<template>
    <Head title="Create Invoice - Step 2" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;0.05&quot;%3E%3Ccircle cx=&quot;30&quot; cy=&quot;30&quot; r=&quot;2&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
            <div class="relative px-6 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-right">
                        <h1 class="text-3xl font-bold text-white mb-2">Create Invoice</h1>
                        <p class="text-purple-200 text-sm">Step 2: Select Orders</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <Button @click="goBackToStep1" class="bg-white/10 backdrop-blur-sm border border-white/20 text-white hover:bg-white/20 transition-all duration-300">
                            <ArrowLeft class="h-4 w-4 mr-2" />
                            Back to Customer Selection
                        </Button>
                    </div>
                </div>

                <!-- Progress Steps -->
                <div class="mt-8">
                    <div class="flex items-center justify-center space-x-8">
                        <!-- Step 1 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-300">Select Customer</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 2 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">2</span>
                            </div>
                            <span class="text-sm font-semibold text-blue-300">Select Orders</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-white/30"></div>

                        <!-- Step 3 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">3</span>
                            </div>
                            <span class="text-sm font-medium text-white/70">Invoice Details</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-white/30"></div>

                        <!-- Step 4 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">4</span>
                            </div>
                            <span class="text-sm font-medium text-white/70">Preview</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6">
            <!-- Customer Info -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-emerald-100 rounded-lg">
                            <Building2 class="h-5 w-5 text-emerald-600" />
                        </div>
                        <span>Selected Customer</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-6">
                    <div class="space-y-5">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-xl flex items-center justify-center">
                                <Building2 class="h-6 w-6 text-emerald-600" />
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 text-lg">{{ customer.name }}</h3>
                                <p class="text-sm text-gray-600">Customer detail for selected invoice target</p>
                            </div>
                        </div>

                        <div v-if="customerInfoItems.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                            <div
                                v-for="item in customerInfoItems"
                                :key="item.label"
                                class="rounded-lg border border-emerald-100 bg-white p-3"
                            >
                                <p class="text-xs font-medium uppercase tracking-wide text-emerald-600 mb-1">{{ item.label }}</p>
                                <div class="flex items-center gap-2 text-sm text-gray-700">
                                    <component :is="item.icon" class="h-4 w-4 text-emerald-500" />
                                    <span class="font-medium">{{ item.value }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Instructions -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <ShoppingCart class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Select Orders</span>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Choose which delivered orders to include in this invoice
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center space-x-3">
                            <Checkbox 
                                :model-value="isIndeterminate ? 'indeterminate' : isAllSelected"
                                @update:model-value="selectAllOrders"
                                class="h-5 w-5"
                            />
                            <span class="text-sm font-medium text-gray-700">
                                Select All Orders ({{ orders.length }} orders)
                            </span>
                        </div>
                        <div v-if="selectedOrderIds.length > 0" class="text-right">
                            <p class="text-sm text-gray-600">Selected: {{ selectedOrderIds.length }} orders</p>
                            <p class="text-lg font-semibold text-emerald-600">
                                Total: {{ formatCurrency(totalSelectedAmount) }}
                            </p>
                        </div>
                    </div>

                    <div v-if="orders.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <Card
                            v-for="order in orders"
                            :key="order.id"
                            class="border border-slate-200 bg-white shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 cursor-pointer"
                            :class="selectedOrderIds.includes(order.id) ? 'ring-2 ring-blue-500 shadow-blue-500/20 border-blue-200' : ''"
                        >
                            <CardContent class="p-5">
                                <div class="flex items-start justify-between gap-4" @click="selectOrder(order.id)">
                                    <div class="flex items-start space-x-4 min-w-0">
                                        <Checkbox
                                            :model-value="selectedOrderIds.includes(order.id)"
                                            @click.stop
                                            @update:model-value="selectOrder(order.id)"
                                            class="h-5 w-5 mt-1"
                                        />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 mb-3">
                                                <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                                                    <Package class="h-4 w-4 text-blue-600" />
                                                </div>
                                                <h3 class="font-semibold text-gray-900 truncate">{{ order.order_number }}</h3>
                                                <Badge v-if="selectedOrderIds.includes(order.id)" class="bg-blue-600 text-white border-0">Selected</Badge>
                                            </div>

                                            <div class="grid grid-cols-1 gap-2 text-sm text-gray-600">
                                                <div class="flex items-center gap-2">
                                                    <Building2 class="h-4 w-4 text-gray-400" />
                                                    <span class="truncate">{{ order.customer.name }}</span>
                                                </div>

                                                <div v-if="order.consignee" class="flex items-center gap-2">
                                                    <Building2 class="h-4 w-4 text-gray-400" />
                                                    <span class="truncate">Consignee: {{ order.consignee.company }}</span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <MapPin class="h-4 w-4 text-gray-400" />
                                                    <span class="font-medium text-gray-700">{{ order.origin }} -> {{ order.destination }}</span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <Package class="h-4 w-4 text-gray-400" />
                                                    <span class="truncate">{{ order.load }}</span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <Calendar class="h-4 w-4 text-gray-400" />
                                                    <span>ETD: {{ formatDate(order.etd) }} | ETA: {{ formatDate(order.eta) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <p class="text-xs text-gray-500 mb-1">Sales Amount</p>
                                        <div class="text-lg font-bold text-emerald-600 mb-2">
                                            {{ formatCurrency(order.sales_amount) }}
                                        </div>
                                        <Badge variant="outline" class="text-xs">
                                            {{ order.industry_sector.name }}
                                        </Badge>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <div v-else class="text-center py-12">
                        <div class="w-16 h-16 bg-gradient-to-br from-slate-100 to-slate-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <ShoppingCart class="h-8 w-8 text-slate-400" />
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No orders available</h3>
                        <p class="text-gray-600 mb-6">This customer doesn't have any delivered orders that haven't been invoiced yet.</p>
                        <Button @click="goBackToStep1" variant="outline">
                            <ArrowLeft class="h-4 w-4 mr-2" />
                            Back to Customer Selection
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Action Buttons -->
            <div v-if="orders.length > 0" class="flex justify-between">
                <Button @click="goBackToStep1" variant="outline" class="h-12 px-6 rounded-xl">
                    <ArrowLeft class="h-5 w-5 mr-2" />
                    Back to Customer Selection
                </Button>
                
                <div class="flex items-center space-x-4">
                    <div v-if="selectedOrderIds.length > 0" class="text-right">
                        <p class="text-sm text-gray-600">Selected: {{ selectedOrderIds.length }} orders</p>
                        <p class="text-lg font-semibold text-emerald-600">
                            Total Amount: {{ formatCurrency(totalSelectedAmount) }}
                        </p>
                    </div>
                    <Button 
                        @click="proceedToStep3"
                        :disabled="selectedOrderIds.length === 0"
                        class="h-12 px-6 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Next Step
                        <ArrowRight class="h-5 w-5 ml-2" />
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

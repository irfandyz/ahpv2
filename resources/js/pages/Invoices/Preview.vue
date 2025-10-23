<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { 
    ArrowLeft,
    Save,
    Receipt,
    Building2,
    Calendar,
    DollarSign,
    Package,
    FileText,
    CheckCircle
} from 'lucide-vue-next';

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
    due_date: number;
}

interface Totals {
    total_cost: number;
    total_sales: number;
}

interface InvoiceData {
    customer_id: number;
    order_ids: number[];
    invoice_number: string;
    date: string;
    type: string;
    due_date: number;
    description: string;
    total_amount: number;
}

interface Props {
    customer: Customer;
    orders: Order[];
    totals: Totals;
    invoiceData: InvoiceData;
}

const props = defineProps<Props>();

const form = useForm({
    customer_id: props.invoiceData.customer_id,
    order_ids: props.invoiceData.order_ids,
    invoice_number: props.invoiceData.invoice_number,
    date: props.invoiceData.date,
    type: props.invoiceData.type,
    due_date: props.invoiceData.due_date,
    description: props.invoiceData.description,
    total_amount: props.invoiceData.total_amount,
});

const goBackToStep3 = () => {
    router.get(route('invoices.create-step3'), {
        customer_id: props.customer.id,
        order_ids: props.orders.map(order => order.id)
    });
};

const saveInvoice = () => {
    form.post(route('invoices.store'), {
        onSuccess: () => {
            // Redirect handled by controller
        },
    });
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

const getTypeLabel = (type: string) => {
    const labels = {
        cash: 'Cash',
        term_of_payment: 'Term of Payment',
    };
    return labels[type as keyof typeof labels] || type;
};

// Calculate order cost total
const getOrderCostTotal = (order: Order) => {
    return order.order_costs.reduce((total, cost) => {
        return total + cost.order_cost_details.reduce((costTotal, detail) => {
            return costTotal + detail.amount;
        }, 0);
    }, 0);
};

// Calculate markup
const markupAmount = computed(() => {
    return form.total_amount - props.totals.total_cost;
});

const markupPercentage = computed(() => {
    if (props.totals.total_cost === 0) return 0;
    return ((form.total_amount - props.totals.total_cost) / props.totals.total_cost) * 100;
});
</script>

<template>
    <Head title="Preview Invoice" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
        <!-- Header -->
        <div class="bg-white/80 backdrop-blur-sm border-b border-slate-200/60 shadow-sm">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-slate-800 to-slate-600 bg-clip-text text-transparent">
                            Preview Invoice
                        </h1>
                        <p class="text-slate-600 mt-2">Review invoice details before saving</p>
                    </div>
                    <Button @click="goBackToStep3" variant="outline" class="h-12 px-6 rounded-xl">
                        <ArrowLeft class="h-5 w-5 mr-2" />
                        Back to Invoice Details
                    </Button>
                </div>

                <!-- Progress Steps -->
                <div class="mt-8">
                    <div class="flex items-center justify-center space-x-8">
                        <!-- Step 1 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-600">Select Customer</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 2 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-600">Select Orders</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 3 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-600">Invoice Details</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 4 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">4</span>
                            </div>
                            <span class="text-sm font-semibold text-blue-600">Preview</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Invoice Header -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Receipt class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Invoice Preview</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <!-- Invoice Info -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Invoice Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Invoice Number:</span>
                                    <span class="font-semibold text-gray-900">{{ invoiceData.invoice_number }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Date:</span>
                                    <span class="font-semibold text-gray-900">{{ formatDate(invoiceData.date) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Due Date:</span>
                                    <span class="font-semibold text-gray-900">{{ invoiceData.due_date }} days</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Type:</span>
                                    <Badge variant="outline">{{ getTypeLabel(invoiceData.type) }}</Badge>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Info -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Customer Information</h3>
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-lg flex items-center justify-center">
                                    <Building2 class="h-5 w-5 text-emerald-600" />
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">{{ customer.name }}</p>
                                    <p class="text-sm text-gray-600">Customer ID: {{ customer.id }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div v-if="invoiceData.description" class="mt-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Description</h3>
                        <p class="text-gray-700 bg-slate-50 p-4 rounded-lg">{{ invoiceData.description }}</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Orders Details -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Package class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Order Details</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-slate-50/80 border-b border-slate-200/50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Order #</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Route</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Load</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Total Cost</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Sales Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/50">
                                <tr v-for="order in orders" :key="order.id" class="hover:bg-slate-50/50 transition-colors duration-200">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                                                <Package class="h-4 w-4 text-blue-600" />
                                            </div>
                                            <span class="font-medium text-gray-900">{{ order.order_number }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-gray-700">{{ order.origin }} → {{ order.destination }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-gray-700">{{ order.load }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-gray-900">{{ formatCurrency(getOrderCostTotal(order)) }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-emerald-600">{{ formatCurrency(order.sales_amount) }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Financial Summary -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-emerald-100 rounded-lg">
                            <DollarSign class="h-5 w-5 text-emerald-600" />
                        </div>
                        <span>Financial Summary</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Total Cost -->
                        <div class="text-center p-6 bg-white/60 backdrop-blur-sm rounded-xl border border-gray-200/50 shadow-sm">
                            <div class="w-12 h-12 bg-gradient-to-br from-gray-100 to-slate-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                <DollarSign class="h-6 w-6 text-gray-600" />
                            </div>
                            <div class="text-sm font-medium text-gray-600 mb-1">Total Cost</div>
                            <div class="text-2xl font-bold text-gray-700">{{ formatCurrency(totals.total_cost) }}</div>
                        </div>

                        <!-- Total Sales -->
                        <div class="text-center p-6 bg-white/60 backdrop-blur-sm rounded-xl border border-blue-200/50 shadow-sm">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                <DollarSign class="h-6 w-6 text-blue-600" />
                            </div>
                            <div class="text-sm font-medium text-gray-600 mb-1">Total Sales</div>
                            <div class="text-2xl font-bold text-blue-700">{{ formatCurrency(totals.total_sales) }}</div>
                        </div>

                        <!-- Invoice Amount -->
                        <div class="text-center p-6 bg-white/60 backdrop-blur-sm rounded-xl border border-emerald-200/50 shadow-sm">
                            <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                <Receipt class="h-6 w-6 text-emerald-600" />
                            </div>
                            <div class="text-sm font-medium text-gray-600 mb-1">Invoice Amount</div>
                            <div class="text-2xl font-bold text-emerald-700">{{ formatCurrency(form.total_amount) }}</div>
                        </div>
                    </div>

                    <!-- Markup Analysis -->
                    <div v-if="markupAmount !== 0" class="mt-6 p-6 bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 border border-blue-200/30 rounded-xl">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                                     :class="markupAmount >= 0 ? 'bg-green-500' : 'bg-red-500'">
                                    <span class="text-white font-bold text-sm">
                                        {{ markupAmount >= 0 ? '✓' : '⚠' }}
                                    </span>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-700">
                                        {{ markupAmount >= 0 ? 'Profit Margin' : 'Loss Margin' }}
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        {{ markupAmount >= 0 ? 'This invoice will generate profit' : 'This invoice will result in a loss' }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold" :class="markupAmount >= 0 ? 'text-green-700' : 'text-red-700'">
                                    {{ formatCurrency(Math.abs(markupAmount)) }}
                                </div>
                                <div class="text-xs text-gray-600">
                                    {{ markupAmount >= 0 ? 'Net Profit' : 'Net Loss' }}
                                </div>
                                <div class="text-xs font-medium" :class="markupAmount >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ markupPercentage >= 0 ? '+' : '' }}{{ markupPercentage.toFixed(1) }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Action Buttons -->
            <div class="flex justify-between">
                <Button @click="goBackToStep3" variant="outline" class="h-12 px-6 rounded-xl">
                    <ArrowLeft class="h-5 w-5 mr-2" />
                    Back to Invoice Details
                </Button>
                
                <Button 
                    @click="saveInvoice"
                    :disabled="form.processing"
                    class="h-12 px-6 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <Save class="h-5 w-5 mr-2" />
                    {{ form.processing ? 'Saving...' : 'Save Invoice' }}
                </Button>
            </div>
        </div>
    </div>
</template>

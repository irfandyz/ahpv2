<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Textarea } from '@/components/ui/textarea';
import { 
    ArrowLeft,
    ArrowRight,
    Receipt,
    Building2,
    Calendar,
    DollarSign,
    CheckCircle,
    Package,
    FileText,
    Save,
    User,
    Phone,
    Mail,
    MapPin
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
    code?: string;
    phone?: string;
    email?: string;
    address?: string;
    pic_name?: string;
    pic_phone?: string;
    npwp?: string;
}

interface Totals {
    total_cost: number;
    total_sales: number;
}

interface Props {
    customer: Customer;
    orders: Order[];
    totals: Totals;
    suggested_invoice_number: string;
}

const props = defineProps<Props>();

// Form data
const form = useForm({
    customer_id: props.customer.id,
    order_ids: props.orders.map(order => order.id),
    invoice_number: props.suggested_invoice_number,
    date: new Date().toISOString().split('T')[0],
    type: 'term_of_payment' as 'cash' | 'term_of_payment',
    due_date: props.customer.due_date,
    description: '',
    total_amount: props.totals.total_sales,
});

const goBackToStep2 = () => {
    router.get(route('invoices.create-step2'), {
        customer_id: props.customer.id
    });
};

const previewInvoice = () => {
    form.post(route('invoices.preview'), {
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

// Calculate order cost total
const getOrderCostTotal = (order: Order) => {
    return order.order_costs.reduce((total, cost) => {
        return total + cost.order_cost_details.reduce((costTotal, detail) => {
            return costTotal + detail.amount;
        }, 0);
    }, 0);
};

const customerSummaryItems = computed(() => {
    return [
        { label: 'Customer Code', value: props.customer.code, icon: Building2 },
        { label: 'NPWP', value: props.customer.npwp, icon: FileText },
        { label: 'PIC Name', value: props.customer.pic_name, icon: User },
        { label: 'PIC Phone', value: props.customer.pic_phone, icon: Phone },
        { label: 'Phone', value: props.customer.phone, icon: Phone },
        { label: 'Email', value: props.customer.email, icon: Mail },
        { label: 'Address', value: props.customer.address, icon: MapPin },
    ].filter((item) => item.value);
});

</script>

<template>
    <Head title="Create Invoice - Step 3" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
        <!-- Header -->
        <div class="bg-white/80 backdrop-blur-sm border-b border-slate-200/60 shadow-sm">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-slate-800 to-slate-600 bg-clip-text text-transparent">
                            Create Invoice
                        </h1>
                        <p class="text-slate-600 mt-2">Step 3: Invoice Details</p>
                    </div>
                    <Button @click="goBackToStep2" variant="outline" class="h-12 px-6 rounded-xl">
                        <ArrowLeft class="h-5 w-5 mr-2" />
                        Back to Order Selection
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
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">3</span>
                            </div>
                            <span class="text-sm font-semibold text-blue-600">Invoice Details</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-slate-300"></div>

                        <!-- Step 4 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-slate-200 rounded-full flex items-center justify-center">
                                <span class="text-slate-500 font-bold text-sm">4</span>
                            </div>
                            <span class="text-sm font-medium text-slate-500">Preview</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Customer & Orders Summary -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-emerald-100 rounded-lg">
                            <Building2 class="h-5 w-5 text-emerald-600" />
                        </div>
                        <span>Summary</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Customer Info -->
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-3">Customer</h3>
                            <div class="rounded-xl border border-emerald-100 bg-white p-4 space-y-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-lg flex items-center justify-center">
                                        <Building2 class="h-5 w-5 text-emerald-600" />
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-900">{{ customer.name }}</p>
                                        <p class="text-sm text-gray-600">Customer invoice summary</p>
                                    </div>
                                </div>

                                <div v-if="customerSummaryItems.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div
                                        v-for="item in customerSummaryItems"
                                        :key="item.label"
                                        class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"
                                    >
                                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500 mb-1">{{ item.label }}</p>
                                        <div class="flex items-center gap-2 text-sm text-slate-700">
                                            <component :is="item.icon" class="h-4 w-4 text-emerald-600" />
                                            <span class="font-medium">{{ item.value }}</span>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Orders Summary -->
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-3">Selected Orders</h3>
                            <div class="rounded-xl border border-blue-100 bg-white p-4 space-y-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                                        <Package class="h-5 w-5 text-blue-600" />
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-900">{{ orders.length }} Orders Selected</p>
                                        <p class="text-sm text-gray-600">Order summary for this invoice</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500 mb-1">Total Orders</p>
                                        <div class="flex items-center gap-2 text-sm text-slate-700">
                                            <Package class="h-4 w-4 text-blue-600" />
                                            <span class="font-medium">{{ orders.length }} orders</span>
                                        </div>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500 mb-1">Total Cost</p>
                                        <div class="flex items-center gap-2 text-sm text-slate-700">
                                            <DollarSign class="h-4 w-4 text-blue-600" />
                                            <span class="font-medium">{{ formatCurrency(totals.total_cost) }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between rounded-lg bg-blue-50 border border-blue-100 px-3 py-2">
                                    <span class="text-sm text-blue-700">Total Sales</span>
                                    <Badge class="bg-blue-600 text-white border-0">{{ formatCurrency(totals.total_sales) }}</Badge>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Invoice Form -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Receipt class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Invoice Details</span>
                    </CardTitle>
                    <CardDescription class="text-gray-600 mt-2">
                        Fill in the invoice information
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Invoice Number -->
                        <div class="space-y-3">
                            <Label for="invoice_number" class="text-sm font-semibold text-gray-700">
                                Invoice Number *
                            </Label>
                            <div class="flex space-x-2">
                                <Input
                                    id="invoice_number"
                                    v-model="form.invoice_number"
                                    type="text"
                                    placeholder="Invoice number"
                                    readonly
                                    class="h-12 bg-slate-100 border-gray-200 text-slate-700 rounded-xl cursor-not-allowed"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.invoice_number }"
                                />
                            </div>
                            <p class="text-sm text-gray-600">Auto generated with daily sequence format: INV-YYYYMMDD-001</p>
                            <p v-if="form.errors.invoice_number" class="text-sm text-red-600">
                                {{ form.errors.invoice_number }}
                            </p>
                        </div>

                        <!-- Invoice Date -->
                        <div class="space-y-3">
                            <Label for="date" class="text-sm font-semibold text-gray-700">
                                Invoice Date *
                            </Label>
                            <Input
                                id="date"
                                v-model="form.date"
                                type="date"
                                class="h-12 bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl"
                                :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.date }"
                            />
                            <p v-if="form.errors.date" class="text-sm text-red-600">
                                {{ form.errors.date }}
                            </p>
                        </div>

                        <!-- Invoice Type -->
                        <div class="space-y-3">
                            <Label for="type" class="text-sm font-semibold text-gray-700">
                                Invoice Type *
                            </Label>
                            <select
                                id="type"
                                v-model="form.type"
                                class="h-12 w-full px-4 rounded-xl border border-gray-200 bg-white/50 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.type }"
                            >
                                <option value="cash">Cash</option>
                                <option value="term_of_payment">Term of Payment</option>
                            </select>
                            <p v-if="form.errors.type" class="text-sm text-red-600">
                                {{ form.errors.type }}
                            </p>
                        </div>

                        <!-- Due Date -->
                        <div class="space-y-3">
                            <Label for="due_date" class="text-sm font-semibold text-gray-700">
                                Due Date (Days) *
                            </Label>
                            <Input
                                id="due_date"
                                v-model.number="form.due_date"
                                type="number"
                                min="1"
                                placeholder="Due date in days"
                                class="h-12 bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl"
                                :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.due_date }"
                            />
                            <p class="text-sm text-gray-600">
                                Default: {{ customer.due_date }} days (from customer settings)
                            </p>
                            <p v-if="form.errors.due_date" class="text-sm text-red-600">
                                {{ form.errors.due_date }}
                            </p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mt-6 space-y-3">
                        <Label for="description" class="text-sm font-semibold text-gray-700">
                            Description
                        </Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Invoice description (optional)"
                            :rows="3"
                            :class="`bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl ${form.errors.description ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20' : ''}`"
                        />
                        <p v-if="form.errors.description" class="text-sm text-red-600">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <!-- Total Amount -->
                    <div class="mt-6 space-y-3">
                        <Label for="total_amount" class="text-sm font-semibold text-gray-700">
                            Invoice Amount *
                        </Label>
                        <Input
                            id="total_amount"
                            v-model.number="form.total_amount"
                            type="number"
                            min="0"
                            placeholder="Invoice amount"
                            class="h-12 bg-white/50 border-gray-200 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl"
                            :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.total_amount }"
                        />
                        <p class="text-sm text-gray-600">
                            Default: {{ formatCurrency(totals.total_sales) }} (Total Sales)
                        </p>
                        <p v-if="form.errors.total_amount" class="text-sm text-red-600">
                            {{ form.errors.total_amount }}
                        </p>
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
                    <CardDescription class="text-gray-600 mt-2">
                        Review the selected orders and their costs
                    </CardDescription>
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

            <!-- Action Buttons -->
            <div class="flex justify-between">
                <Button @click="goBackToStep2" variant="outline" class="h-12 px-6 rounded-xl">
                    <ArrowLeft class="h-5 w-5 mr-2" />
                    Back to Order Selection
                </Button>
                
                <Button 
                    @click="previewInvoice"
                    :disabled="form.processing"
                    class="h-12 px-6 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <FileText class="h-5 w-5 mr-2" />
                    Preview Invoice
                </Button>
            </div>
        </div>
    </div>
</template>

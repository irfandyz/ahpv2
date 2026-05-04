<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { 
    ArrowLeft,
    ArrowRight,
    Building2,
    Users,
    Search,
    Receipt,
    CheckCircle,
    Clock
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Customer {
    id: number;
    name: string;
    orders_count: number;
}

interface Props {
    customers: Customer[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Invoices', href: '/invoices' },
    { title: 'Create Invoice', href: '/invoices/create-step1' },
];

const selectedCustomerId = ref<number | null>(null);
const searchCustomer = ref('');

const filteredCustomers = computed(() => {
    const keyword = searchCustomer.value.trim().toLowerCase();

    if (!keyword) {
        return props.customers;
    }

    return props.customers.filter((customer) =>
        customer.name.toLowerCase().includes(keyword)
    );
});

const selectCustomer = (customerId: number) => {
    selectedCustomerId.value = customerId;
};

const proceedToStep2 = () => {
    if (selectedCustomerId.value) {
        router.get(route('invoices.create-step2'), {
            customer_id: selectedCustomerId.value
        });
    }
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};
</script>

<template>
    <Head title="Create Invoice - Step 1" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;0.05&quot;%3E%3Ccircle cx=&quot;30&quot; cy=&quot;30&quot; r=&quot;2&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
            <div class="relative px-6 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-right">
                        <h1 class="text-3xl font-bold text-white mb-2">Create Invoice</h1>
                        <p class="text-purple-200 text-sm">Step 1: Select Customer</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <Link :href="route('invoices.index')">
                            <Button class="bg-white/10 backdrop-blur-sm border border-white/20 text-white hover:bg-white/20 transition-all duration-300">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back to Invoices
                            </Button>
                        </Link>
                    </div>
                </div>

                <!-- Progress Steps -->
                <div class="mt-8">
                    <div class="flex items-center justify-center space-x-8">
                        <!-- Step 1 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">1</span>
                            </div>
                            <span class="text-sm font-semibold text-blue-300">Select Customer</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-white/30"></div>

                        <!-- Step 2 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">2</span>
                            </div>
                            <span class="text-sm font-medium text-white/70">Select Orders</span>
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
            <!-- Instructions -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                        <div>
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Users class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Select Customer</span>
                            </CardTitle>
                            <CardDescription class="text-gray-600 mt-2">
                                Choose a customer who has delivered orders that haven't been invoiced yet
                            </CardDescription>
                        </div>

                        <div class="relative w-full md:w-80">
                            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                v-model="searchCustomer"
                                type="text"
                                placeholder="Search customer name..."
                                class="h-10 w-full rounded-lg border border-blue-100 bg-white pl-10 pr-3 text-sm text-gray-700 shadow-sm outline-none transition focus:border-blue-300 focus:ring-2 focus:ring-blue-200"
                            />
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="p-8">
                    <div v-if="customers.length > 0" class="space-y-6">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <Card
                                v-for="customer in filteredCustomers"
                                :key="customer.id"
                                @click="selectCustomer(customer.id)"
                                class="bg-white border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 hover:-translate-y-1 cursor-pointer"
                                :class="selectedCustomerId === customer.id ? 'ring-2 ring-blue-500 shadow-blue-500/20' : ''"
                            >
                                <CardContent class="p-6">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-xl flex items-center justify-center">
                                                <Building2 class="h-6 w-6 text-emerald-600" />
                                            </div>
                                            <div>
                                                <h3 class="font-semibold text-gray-900 text-lg">{{ customer.name }}</h3>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <Badge variant="outline" class="text-xs mb-2">
                                                <Clock class="h-3 w-3 mr-1" />
                                                {{ customer.orders_count }} orders pending
                                            </Badge>
                                            <div v-if="selectedCustomerId === customer.id" class="flex items-center text-green-600">
                                                <CheckCircle class="h-4 w-4 mr-1" />
                                                <span class="text-xs font-medium">Selected</span>
                                            </div>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        <div v-if="filteredCustomers.length === 0" class="text-center py-8">
                            <h3 class="text-base font-semibold text-gray-900 mb-2">No matching customer found</h3>
                            <p class="text-sm text-gray-600">Try a different keyword to find the customer.</p>
                        </div>
                    </div>

                    <div v-else class="text-center py-8">
                        <div class="w-16 h-16 bg-gradient-to-br from-slate-100 to-slate-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <Receipt class="h-8 w-8 text-slate-400" />
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No customers available</h3>
                        <p class="text-gray-600 mb-6">There are no customers with delivered orders that haven't been invoiced yet.</p>
                        <Link :href="route('invoices.index')">
                            <Button variant="outline">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back to Invoices
                            </Button>
                        </Link>
                    </div>
                </CardContent>
            </Card>

            <!-- Action Buttons -->
            <div v-if="customers.length > 0" class="flex justify-end space-x-4">
                <Link :href="route('invoices.index')">
                    <Button variant="outline" class="h-12 px-6 rounded-xl">
                        Cancel
                    </Button>
                </Link>
                <Button 
                    @click="proceedToStep2"
                    :disabled="!selectedCustomerId"
                    class="h-12 px-6 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    Next Step
                    <ArrowRight class="h-5 w-5 ml-2" />
                </Button>
            </div>
        </div>
    </AppLayout>
</template>

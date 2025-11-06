<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { 
    ArrowLeft, 
    Edit, 
    Building2, 
    MapPin, 
    Phone, 
    Mail, 
    FileText, 
    Calendar,
    Package,
    User,
    CreditCard,
    Eye
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Order {
    id: number;
    order_number: string;
    origin: string;
    destination: string;
    status: string;
    industry_sector?: {
        id: number;
        name: string;
    };
    created_at: string;
}

interface Customer {
    id: number;
    name: string;
    address?: string | null;
    phone?: string | null;
    email?: string | null;
    npwp?: string | null;
    pic_name?: string | null;
    pic_phone?: string | null;
    due_date?: number | null;
    orders?: Order[];
    orders_count?: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    customer: Customer;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Customers',
        href: '/customers',
    },
    {
        title: props.customer.name,
        href: `/customers/${props.customer.id}`,
    },
];

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`${customer.name} - Customer Details`" />

        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <Link :href="route('customers.index')">
                            <Button variant="outline" size="sm" class="bg-white/10 backdrop-blur-sm border-white/20 text-white hover:bg-white/20">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back
                            </Button>
                        </Link>
                        <div class="flex-shrink-0">
                            <div class="relative">
                                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                                    <Building2 class="h-8 w-8 text-white" />
                                </div>
                            </div>
                        </div>
                        <div class="text-white">
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">{{ customer.name }}</h1>
                            <p class="mt-2 text-lg text-blue-200">Customer Details & Information</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        <Link :href="route('customers.edit', customer.id)">
                            <Button class="bg-white/10 backdrop-blur-sm border-white/20 text-white hover:bg-white/20 border">
                                <Edit class="h-4 w-4 mr-2" />
                                Edit Customer
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6">
            <div class="max-w-7xl mx-auto space-y-6">
                <!-- Customer Information Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Company Information -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Building2 class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Company Information</span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-6 space-y-4">
                            <div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-100/50">
                                <h3 class="text-lg font-semibold text-gray-900 mb-1">{{ customer.name }}</h3>
                                <p class="text-sm text-gray-600">Company Name</p>
                            </div>
                            <Separator />
                            <div class="space-y-3">
                                <div v-if="customer.npwp" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                    <div class="p-2 bg-purple-100 rounded-lg">
                                        <FileText class="h-4 w-4 text-purple-600" />
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium text-gray-900 font-mono">{{ customer.npwp }}</p>
                                        <p class="text-xs text-gray-500 mt-1">NPWP</p>
                                    </div>
                                </div>
                                <div v-if="customer.address" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                    <div class="p-2 bg-blue-100 rounded-lg">
                                        <MapPin class="h-4 w-4 text-blue-600" />
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium text-gray-900">{{ customer.address }}</p>
                                        <p class="text-xs text-gray-500 mt-1">Address</p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Contact Information -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-green-50 to-emerald-50 border-b border-green-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <Mail class="h-5 w-5 text-green-600" />
                                </div>
                                <span>Contact Information</span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-6 space-y-3">
                            <div v-if="customer.phone" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <Phone class="h-4 w-4 text-green-600" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">{{ customer.phone }}</p>
                                    <p class="text-xs text-gray-500 mt-1">Phone Number</p>
                                </div>
                            </div>
                            <Separator v-if="customer.phone && customer.email" />
                            <div v-if="customer.email" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="p-2 bg-purple-100 rounded-lg">
                                    <Mail class="h-4 w-4 text-purple-600" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">{{ customer.email }}</p>
                                    <p class="text-xs text-gray-500 mt-1">Email Address</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- PIC & Payment Terms -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Person in Charge (PIC) -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-purple-50 to-pink-50 border-b border-purple-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-purple-100 rounded-lg">
                                    <User class="h-5 w-5 text-purple-600" />
                                </div>
                                <span>Person in Charge (PIC)</span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-6 space-y-3">
                            <div v-if="customer.pic_name" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="p-2 bg-amber-100 rounded-lg">
                                    <User class="h-4 w-4 text-amber-600" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">{{ customer.pic_name }}</p>
                                    <p class="text-xs text-gray-500 mt-1">PIC Name</p>
                                </div>
                            </div>
                            <Separator v-if="customer.pic_name && customer.pic_phone" />
                            <div v-if="customer.pic_phone" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Phone class="h-4 w-4 text-blue-600" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">{{ customer.pic_phone }}</p>
                                    <p class="text-xs text-gray-500 mt-1">PIC Phone</p>
                                </div>
                            </div>
                            <div v-if="!customer.pic_name && !customer.pic_phone" class="text-center py-4 text-gray-400 text-sm">
                                No PIC information available
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Payment Terms & System Info -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-amber-50 to-orange-50 border-b border-amber-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-amber-100 rounded-lg">
                                    <CreditCard class="h-5 w-5 text-amber-600" />
                                </div>
                                <span>Payment Terms & System Info</span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-6 space-y-3">
                            <div v-if="customer.due_date" class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="p-2 bg-amber-100 rounded-lg">
                                    <CreditCard class="h-4 w-4 text-amber-600" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">{{ customer.due_date }} days</p>
                                    <p class="text-xs text-gray-500 mt-1">Default Debit Due Date</p>
                                </div>
                            </div>
                            <Separator />
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div class="p-3 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-100/50">
                                    <h4 class="font-semibold text-gray-900 mb-1 flex items-center gap-2 text-sm">
                                        <Calendar class="h-4 w-4 text-blue-600" />
                                        Created
                                    </h4>
                                    <p class="text-sm text-gray-700">{{ formatDate(customer.created_at) }}</p>
                                </div>
                                <div class="p-3 bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-100/50">
                                    <h4 class="font-semibold text-gray-900 mb-1 flex items-center gap-2 text-sm">
                                        <Calendar class="h-4 w-4 text-green-600" />
                                        Last Updated
                                    </h4>
                                    <p class="text-sm text-gray-700">{{ formatDate(customer.updated_at) }}</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Recent Orders Section -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                    <CardHeader class="bg-gradient-to-r from-orange-50 to-amber-50 border-b border-orange-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-orange-100 rounded-lg">
                                <Package class="h-5 w-5 text-orange-600" />
                            </div>
                            <span>Recent Orders</span>
                            <Badge variant="secondary" class="ml-2 bg-orange-100 text-orange-800 border-orange-200">{{ customer.orders?.length || customer.orders_count || 0 }}</Badge>
                        </CardTitle>
                        <CardDescription>
                            Latest orders for this customer
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="p-6">
                        <div v-if="customer.orders && customer.orders.length > 0" class="space-y-3">
                            <div v-for="order in customer.orders" :key="order.id" 
                                 class="flex items-center justify-between p-4 bg-gradient-to-r from-gray-50 to-gray-100/50 rounded-xl border border-gray-200 hover:shadow-md transition-all duration-300">
                                <div class="flex items-center space-x-4 flex-1">
                                    <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center shadow-sm">
                                        <Package class="h-6 w-6 text-blue-600" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-3 mb-1">
                                            <h4 class="font-semibold text-gray-900">{{ order.order_number }}</h4>
                                            <Badge variant="outline" class="border-gray-300 bg-white">{{ order.status }}</Badge>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2 text-xs text-gray-600">
                                            <div class="flex items-center gap-1">
                                                <MapPin class="h-3 w-3" />
                                                <span><strong>From:</strong> {{ order.origin }}</span>
                                            </div>
                                            <div class="flex items-center gap-1">
                                                <MapPin class="h-3 w-3" />
                                                <span><strong>To:</strong> {{ order.destination }}</span>
                                            </div>
                                            <div v-if="order.industry_sector" class="flex items-center gap-1">
                                                <Building2 class="h-3 w-3" />
                                                <span>{{ order.industry_sector.name }}</span>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2 mt-2">
                                            <Calendar class="h-3 w-3 text-gray-400" />
                                            <span class="text-xs text-gray-500">
                                                {{ formatDate(order.created_at) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <Link :href="route('orders.show', order.id)">
                                        <Button variant="outline" size="sm" class="rounded-xl border-gray-300 hover:border-blue-300 hover:bg-blue-50">
                                            <Eye class="h-4 w-4 mr-2" />
                                            View
                                        </Button>
                                    </Link>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-12">
                            <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
                                <Package class="h-10 w-10 text-gray-400" />
                            </div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">No Orders Yet</h3>
                            <p class="text-gray-500 mb-4">This customer hasn't had any orders yet.</p>
                            <Link :href="route('orders.create')">
                                <Button class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                                    <Package class="h-4 w-4 mr-2" />
                                    Create First Order
                                </Button>
                            </Link>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>

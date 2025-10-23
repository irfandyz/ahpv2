<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { 
    ArrowLeft, 
    Edit, 
    Trash2, 
    Car, 
    MapPin, 
    Phone, 
    User, 
    Globe, 
    Calendar,
    Truck,
    Ship,
    Train,
    Plane,
    Package
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface OrderCost {
    id: number;
    moda: string;
    type: 'vendor' | 'fleet';
    description?: string;
    created_at: string;
    total_cost: number;
    order_cost_details: {
        id: number;
        name: string;
        amount: number;
        description?: string;
    }[];
    order: {
        id: number;
        order_number: string;
        status: string;
        customer: {
            name: string;
        };
    };
}

interface Fleet {
    id: number;
    plate_number: string;
    description?: string;
    fleet_type: {
        id: number;
        name: string;
    };
    order_costs: OrderCost[];
    order_costs_count: number;
    created_at: string;
    updated_at: string;
}

interface Analytics {
    total: {
        count: number;
        sales: number;
        costs: number;
        profit: number;
        profit_margin: number;
    };
}

interface Props {
    fleet: Fleet;
    analytics: Analytics;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Fleets', href: '/fleets' },
    { title: props.fleet.plate_number, href: '#' },
];

const getModaIcon = (moda: string) => {
    const modaLower = moda.toLowerCase();
    if (modaLower.includes('truck') || modaLower.includes('land')) return Truck;
    if (modaLower.includes('ship') || modaLower.includes('sea')) return Ship;
    if (modaLower.includes('train')) return Train;
    if (modaLower.includes('plane') || modaLower.includes('air')) return Plane;
    return Package;
};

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

const getTotalCost = (orderCost: OrderCost) => {
    if (orderCost.total_cost && !isNaN(orderCost.total_cost)) {
        return orderCost.total_cost;
    }
    
    // Fallback: calculate from order cost details
    if (orderCost.order_cost_details && orderCost.order_cost_details.length > 0) {
        return orderCost.order_cost_details.reduce((sum, detail) => sum + (detail.amount || 0), 0);
    }
    
    return 0;
};
</script>

<template>
    <Head :title="`${fleet.plate_number} - Fleet Details`" />
    
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-5">
            <!-- Header Actions -->
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <Link :href="route('fleets.index')">
                        <Button variant="outline" size="sm">
                            <ArrowLeft class="h-4 w-4 mr-2" />
                            Back to Fleets
                        </Button>
                    </Link>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('fleets.edit', fleet.id)">
                        <Button variant="outline" size="sm">
                            <Edit class="h-4 w-4 mr-2" />
                            Edit
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- Fleet Information -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Car class="h-5 w-5" />
                        <span>{{ fleet.plate_number }}</span>
                    </CardTitle>
                    <CardDescription>
                        Fleet vehicle information and details
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Car class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Plate Number</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ fleet.plate_number }}</p>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <Package class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium">Fleet Type</span>
                            </div>
                            <p class="text-sm text-gray-600 ml-6">{{ fleet.fleet_type?.name || 'Not assigned' }}</p>
                        </div>
                    </div>
                    
                    <Separator />
                    
                    <div class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <Globe class="h-4 w-4 text-gray-500" />
                            <span class="text-sm font-medium">Description</span>
                        </div>
                        <p class="text-sm text-gray-600 ml-6">{{ fleet.description || 'No description provided' }}</p>
                    </div>
                    
                    <div class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <Calendar class="h-4 w-4 text-gray-500" />
                            <span class="text-sm font-medium">Created</span>
                        </div>
                        <p class="text-sm text-gray-600 ml-6">{{ formatDate(fleet.created_at) }}</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Analytics -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Package class="h-5 w-5" />
                        <span>Analytics</span>
                        <Badge variant="secondary" class="ml-2">{{ fleet.order_costs_count }}</Badge>
                    </CardTitle>
                    <CardDescription>
                        Performance metrics based on order costs
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="text-center">
                            <p class="text-2xl font-bold text-gray-900">{{ analytics.total.count }}</p>
                            <p class="text-sm text-gray-600">Total Orders</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-green-600">{{ formatCurrency(analytics.total.sales) }}</p>
                            <p class="text-sm text-gray-600">Total Sales</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-red-600">{{ formatCurrency(analytics.total.costs) }}</p>
                            <p class="text-sm text-gray-600">Total Costs</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-blue-600">{{ formatCurrency(analytics.total.profit) }}</p>
                            <p class="text-sm text-gray-600">Total Profit</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Order Costs History -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Package class="h-5 w-5" />
                        <span>Order Costs History</span>
                        <Badge variant="secondary" class="ml-2">{{ fleet.order_costs?.length || 0 }}</Badge>
                    </CardTitle>
                    <CardDescription>
                        Complete history of order costs associated with this fleet
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div v-if="fleet.order_costs && fleet.order_costs.length > 0" class="space-y-4">
                        <div 
                            v-for="orderCost in fleet.order_costs" 
                            :key="orderCost.id"
                            class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition-colors"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <div class="flex items-center space-x-2">
                                        <component :is="getModaIcon(orderCost.moda)" class="h-4 w-4 text-gray-500" />
                                        <span class="font-medium">{{ orderCost.order.order_number }}</span>
                                    </div>
                                    <Badge :class="getStatusColor(orderCost.order.status)">
                                        {{ orderCost.order.status.replace('_', ' ').toUpperCase() }}
                                    </Badge>
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ formatDate(orderCost.created_at) }}
                                </div>
                            </div>
                            <div class="mt-2 text-sm text-gray-600">
                                <p><strong>Customer:</strong> {{ orderCost.order.customer.name }}</p>
                                <p><strong>Moda:</strong> {{ orderCost.moda }}</p>
                                <p><strong>Type:</strong> {{ orderCost.type }}</p>
                                <p><strong>Total Cost:</strong> <span class="font-semibold text-red-600">{{ formatCurrency(getTotalCost(orderCost)) }}</span></p>
                                <p v-if="orderCost.description"><strong>Description:</strong> {{ orderCost.description }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-8">
                        <Package class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                        <p class="text-gray-500">This fleet hasn't been associated with any order costs yet.</p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
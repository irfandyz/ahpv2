<script setup lang="ts">
import { ref, computed } from 'vue';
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
    Building2, 
    MapPin, 
    Phone, 
    User, 
    FileText, 
    Car, 
    Globe, 
    Calendar,
    Truck,
    Ship,
    Train,
    Plane,
    Package,
    Route,
    TrendingUp,
    TrendingDown,
    Calculator
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Expedition {
    id: number;
    order_number: string;
    title?: string;
    description?: string;
    status: string;
    expedition_type: 'vendor' | 'fleet';
    origin: string;
    destination: string;
    distance: number;
    etd: string;
    eta: string;
    created_at: string;
    updated_at: string;
    vendor_costs?: {
        id: number;
        sales_amount?: number;
        total_cost?: number;
        vendor_cost?: number;
        deposit_cost?: number;
        other_cost?: number;
    };
    fleet_costs?: {
        id: number;
        sales_amount?: number;
        total_cost?: number;
        transportation_cost?: number;
        fuel_cost?: number;
        tolling_cost?: number;
        port_cost?: number;
        insurance_cost?: number;
        driver_cost?: number;
        deposit_cost?: number;
        other_cost?: number;
    };
}

interface VendorAnalytics {
    completed: {
        count: number;
        sales: number;
        costs: number;
        profit: number;
        profit_margin: number;
    };
    other: {
        count: number;
        sales: number;
        costs: number;
        profit: number;
        profit_margin: number;
    };
    total: {
        count: number;
        sales: number;
        costs: number;
        profit: number;
        profit_margin: number;
    };
}

interface Vendor {
    id: number;
    company: string;
    address: string;
    city: string;
    pic: string;
    title_pic: string;
    phone: string;
    moda: string;
    fleet: string;
    area_service_coverage: string;
    due_date: number | null;
    expeditions: Expedition[];
    expeditions_count: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    vendor: Vendor;
    analytics: VendorAnalytics;
}

const props = defineProps<Props>();

// Pagination state
const expeditionsPerPage = ref(10)
const currentPage = ref(1)
const showAll = ref(false)

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Vendors',
        href: '/vendors',
    },
    {
        title: props.vendor.company,
        href: `/vendors/${props.vendor.id}`,
    },
];

const getModaIcon = (moda: string) => {
    switch (moda.toLowerCase()) {
        case 'truck':
            return Truck;
        case 'ship':
            return Ship;
        case 'train':
            return Train;
        case 'air':
            return Plane;
        default:
            return Car;
    }
};

const getModaColor = (moda: string) => {
    switch (moda.toLowerCase()) {
        case 'truck':
            return 'bg-blue-100 text-blue-800 border-blue-200';
        case 'ship':
            return 'bg-indigo-100 text-indigo-800 border-indigo-200';
        case 'train':
            return 'bg-green-100 text-green-800 border-green-200';
        case 'air':
            return 'bg-purple-100 text-purple-800 border-purple-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
};

const getFleetColor = (fleet: string) => {
    switch (fleet.toLowerCase()) {
        case 'small':
            return 'bg-green-100 text-green-800 border-green-200';
        case 'medium':
            return 'bg-yellow-100 text-yellow-800 border-yellow-200';
        case 'large':
            return 'bg-red-100 text-red-800 border-red-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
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
        maximumFractionDigits: 0,
    }).format(amount);
};

const getExpeditionTitle = (expedition: Expedition) => {
    return expedition.title || `${expedition.origin} → ${expedition.destination}`;
};

const getExpeditionSales = (expedition: Expedition) => {
    if (expedition.expedition_type === 'vendor' && expedition.vendor_costs?.sales_amount) {
        return expedition.vendor_costs.sales_amount;
    } else if (expedition.expedition_type === 'fleet' && expedition.fleet_costs?.sales_amount) {
        return expedition.fleet_costs.sales_amount;
    }
    return 0;
};

const getExpeditionCost = (expedition: Expedition) => {
    if (expedition.expedition_type === 'vendor' && expedition.vendor_costs?.total_cost) {
        return expedition.vendor_costs.total_cost;
    } else if (expedition.expedition_type === 'fleet' && expedition.fleet_costs?.total_cost) {
        return expedition.fleet_costs.total_cost;
    }
    return 0;
};

// Computed properties for pagination
const displayedExpeditions = computed(() => {
    if (!props.vendor.expeditions) return []
    if (showAll.value) return props.vendor.expeditions
    return props.vendor.expeditions.slice(0, currentPage.value * expeditionsPerPage.value)
})

const hasMoreExpeditions = computed(() => {
    if (!props.vendor.expeditions) return false
    if (showAll.value) return false
    return currentPage.value * expeditionsPerPage.value < props.vendor.expeditions.length
})

const remainingExpeditions = computed(() => {
    if (!props.vendor.expeditions) return 0
    if (showAll.value) return 0
    return props.vendor.expeditions.length - (currentPage.value * expeditionsPerPage.value)
})

// Pagination methods
const loadMoreExpeditions = () => {
    currentPage.value++
}

const showAllExpeditions = () => {
    showAll.value = true
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`${vendor.company} - Vendor Details`" />

        <div class="space-y-6 p-5">
            <!-- Header -->
            <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
                <div class="flex items-center space-x-4">
                    <Link :href="route('vendors.index')">
                        <Button variant="outline" size="sm">
                            <ArrowLeft class="h-4 w-4 mr-2" />
                            Back to Vendors
                        </Button>
                    </Link>
                    <div>
                        <h1 class="text-2xl font-bold">{{ vendor.company }}</h1>
                        <p class="text-muted-foreground">Vendor Details & Information</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('vendors.edit', vendor.id)">
                        <Button>
                            <Edit class="h-4 w-4 mr-2" />
                            Edit Vendor
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- Vendor Information Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Company Information -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center">
                            <Building2 class="h-5 w-5 mr-2 text-blue-600" />
                            Company Information
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ vendor.company }}</h3>
                            <p class="text-sm text-gray-600">Company Name</p>
                        </div>
                        <Separator />
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <MapPin class="h-4 w-4 mr-2 text-gray-400" />
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ vendor.address }}</p>
                                    <p class="text-xs text-gray-500">Address</p>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <Globe class="h-4 w-4 mr-2 text-gray-400" />
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ vendor.city }}</p>
                                    <p class="text-xs text-gray-500">City</p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Contact Information -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center">
                            <User class="h-5 w-5 mr-2 text-green-600" />
                            Contact Information
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-3">
                            <div>
                                <h3 class="font-semibold text-gray-900">{{ vendor.pic }}</h3>
                                <p class="text-sm text-gray-600">{{ vendor.title_pic }}</p>
                            </div>
                            <Separator />
                            <div class="flex items-center">
                                <Phone class="h-4 w-4 mr-2 text-gray-400" />
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ vendor.phone }}</p>
                                    <p class="text-xs text-gray-500">Phone Number</p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Service Information -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center">
                            <Car class="h-5 w-5 mr-2 text-purple-600" />
                            Service Information
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <component :is="getModaIcon((vendor.moda || '').split(',')[0] || '')" class="h-4 w-4 mr-2 text-gray-400" />
                                <div>
                                    <div class="flex flex-wrap gap-1">
                                        <Badge v-for="m in (vendor.moda || '').split(',').map(v => v.trim()).filter(Boolean)" :key="m" class="border">
                                            {{ m }}
                                        </Badge>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Moda</p>
                                </div>
                            </div>
                            <Separator />
                            <div>
                                <Badge :class="getFleetColor(vendor.fleet)" class="border">
                                    {{ vendor.fleet }}
                                </Badge>
                                <p class="text-xs text-gray-500 mt-1">Fleet</p>
                            </div>
                            <Separator />
                            <div class="flex items-center">
                                <Route class="h-4 w-4 mr-2 text-gray-400" />
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ vendor.area_service_coverage }}</p>
                                    <p class="text-xs text-gray-500">Service Coverage Area</p>
                                </div>
                            </div>
                            <Separator />
                            <div class="flex items-center">
                                <Calendar class="h-4 w-4 mr-2 text-gray-400" />
                                <div>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ vendor.due_date ? `${vendor.due_date} days` : 'Not set' }}
                                    </p>
                                    <p class="text-xs text-gray-500">Default Credit Due Date</p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Analytics Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Completed Expeditions Analytics -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center">
                            <TrendingUp class="h-5 w-5 mr-2 text-green-600" />
                            Completed Expeditions
                            <Badge variant="secondary" class="ml-2">{{ analytics.completed.count }}</Badge>
                        </CardTitle>
                        <CardDescription>
                            Financial performance for completed expeditions
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Sales</p>
                                <p class="text-lg font-semibold text-green-600">{{ formatCurrency(analytics.completed.sales) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Costs</p>
                                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(analytics.completed.costs) }}</p>
                            </div>
                        </div>
                        <Separator />
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Profit</p>
                                <p class="text-lg font-semibold" :class="analytics.completed.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ formatCurrency(analytics.completed.profit) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Margin</p>
                                <p class="text-lg font-semibold" :class="analytics.completed.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ analytics.completed.profit_margin.toFixed(1) }}%
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Other Status Expeditions Analytics -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center">
                            <TrendingDown class="h-5 w-5 mr-2 text-orange-600" />
                            Other Status
                            <Badge variant="secondary" class="ml-2">{{ analytics.other.count }}</Badge>
                        </CardTitle>
                        <CardDescription>
                            Financial performance for pending/in-progress expeditions
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Sales</p>
                                <p class="text-lg font-semibold text-orange-600">{{ formatCurrency(analytics.other.sales) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Costs</p>
                                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(analytics.other.costs) }}</p>
                            </div>
                        </div>
                        <Separator />
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Profit</p>
                                <p class="text-lg font-semibold" :class="analytics.other.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ formatCurrency(analytics.other.profit) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Margin</p>
                                <p class="text-lg font-semibold" :class="analytics.other.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ analytics.other.profit_margin.toFixed(1) }}%
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Total Performance -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center">
                            <Calculator class="h-5 w-5 mr-2 text-blue-600" />
                            Total Performance
                            <Badge variant="secondary" class="ml-2">{{ analytics.total.count }}</Badge>
                        </CardTitle>
                        <CardDescription>
                            Overall financial performance summary
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Total Sales</p>
                                <p class="text-lg font-semibold text-blue-600">{{ formatCurrency(analytics.total.sales) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Total Costs</p>
                                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(analytics.total.costs) }}</p>
                            </div>
                        </div>
                        <Separator />
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Total Profit</p>
                                <p class="text-lg font-semibold" :class="analytics.total.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ formatCurrency(analytics.total.profit) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Total Margin</p>
                                <p class="text-lg font-semibold" :class="analytics.total.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ analytics.total.profit_margin.toFixed(1) }}%
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Expedition History Section -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center">
                        <Package class="h-5 w-5 mr-2 text-orange-600" />
                        Expedition History
                        <Badge variant="secondary" class="ml-2">{{ vendor.expeditions?.length || 0 }}</Badge>
                    </CardTitle>
                    <CardDescription>
                        Complete history of expeditions associated with this vendor with financial details
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div v-if="vendor.expeditions && vendor.expeditions.length > 0" class="space-y-4">
                        <!-- Display expeditions based on current page -->
                        <div v-for="expedition in displayedExpeditions" :key="expedition.id" 
                             class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
                            <div class="flex items-center space-x-4">
                                <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                    <Package class="h-5 w-5 text-blue-600" />
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">{{ getExpeditionTitle(expedition) }}</h4>
                                    <p v-if="expedition.description" class="text-sm text-gray-600">
                                        {{ expedition.description }}
                                    </p>
                                    <div class="flex items-center space-x-4 mt-2">
                                        <div class="flex items-center space-x-2">
                                            <Calendar class="h-3 w-3 text-gray-400" />
                                            <span class="text-xs text-gray-500">
                                                {{ formatDate(expedition.created_at) }}
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-xs text-gray-500">
                                                Sales: {{ formatCurrency(getExpeditionSales(expedition)) }}
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-xs text-gray-500">
                                                Cost: {{ formatCurrency(getExpeditionCost(expedition)) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end space-y-2">
                                <Badge variant="outline">{{ expedition.status }}</Badge>
                                <Badge variant="secondary" class="text-xs">{{ expedition.expedition_type }}</Badge>
                            </div>
                        </div>
                        
                        <!-- Load More Button -->
                        <div v-if="hasMoreExpeditions" class="text-center pt-4">
                            <Button 
                                variant="outline" 
                                @click="loadMoreExpeditions"
                                class="w-full"
                            >
                                <ChevronDown class="mr-2 h-4 w-4" />
                                Show {{ Math.min(10, remainingExpeditions) }} More
                            </Button>
                        </div>
                        
                        <!-- Show All Button -->
                        <div v-if="!hasMoreExpeditions && vendor.expeditions && vendor.expeditions.length > 10" class="text-center pt-4">
                            <Button 
                                variant="outline" 
                                @click="showAllExpeditions"
                                class="w-full"
                            >
                                <Eye class="mr-2 h-4 w-4" />
                                Show All Expeditions
                            </Button>
                        </div>
                    </div>
                    <div v-else class="text-center py-8">
                        <Package class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No Expeditions Yet</h3>
                        <p class="text-gray-500">This vendor hasn't been associated with any expeditions yet.</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Additional Information -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center">
                        <FileText class="h-5 w-5 mr-2 text-gray-600" />
                        Additional Information
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="font-medium text-gray-900 mb-2">Created</h4>
                            <p class="text-sm text-gray-600">{{ formatDate(vendor.created_at) }}</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900 mb-2">Last Updated</h4>
                            <p class="text-sm text-gray-600">{{ formatDate(vendor.updated_at) }}</p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

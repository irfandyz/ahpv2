<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Badge } from '@/components/ui/badge';
import { 
    ArrowLeft, 
    Save, 
    Calendar,
    MapPin,
    Package,
    Truck,
    User,
    Building2,
    DollarSign,
    Plus,
    Trash2,
    Upload,
    FileText,
    List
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

interface Vendor {
    id: number;
    company: string;
    type: string;
    address: string;
    city: string;
    phone: string;
    pic: string;
    title_pic: string;
    moda: string;
    fleet: string;
    area_service_coverage: string;
    due_date: number;
}

interface Driver {
    id: number;
    name: string;
    phone: string;
    license_number: string;
    status: string;
}

interface Fleet {
    id: number;
    plate_number: string;
    fleet_type: {
        name: string;
    };
    driver?: {
        name: string;
        phone: string;
    };
    capacity: number;
    status: string;
}

interface OrderCostDetail {
    name: string;
    amount: number;
    description: string;
}

interface OrderCost {
    moda: string;
    type_unit: string;
    type: 'vendor' | 'fleet';
    vendor_id: string;
    vendor_plate_number: string;
    vendor_driver_name: string;
    fleet_id: string;
    driver_id: string;
    description: string;
    order_cost_details: OrderCostDetail[];
}

interface OrderAttachment {
    file: File | null;
    original_name: string;
    type: 'image' | 'video' | 'document';
    description: string;
}

interface PriceListVendor {
    id: number;
    vendor_id: number;
    origin: string;
    destination: string;
    price_per_kg: number;
    price_per_unit: number;
    unit_type: string;
    min_weight_kg: number;
    description?: string;
    formatted_price_per_kg: string;
    formatted_price_per_unit: string;
    created_at: string;
    updated_at: string;
}

interface Props {
    customers: Customer[];
    consignees: Consignee[];
    industrySectors: IndustrySector[];
    vendors: Vendor[];
    fleets: Fleet[];
    drivers: Driver[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Orders', href: '/orders' },
    { title: 'Create Order', href: '#' },
];

const form = useForm({
    order_number: '',
    customer_id: '',
    consignee_id: '',
    industry_sector_id: '',
    industry_sector_notes: '',
    route_type: 'one_way',
    route_notes: '',
    load: '',
    load_notes: '',
    sales_amount: 0,
    etd_est: '',
    eta_est: '',
    origin: '',
    destination: '',
    description: '',
    order_costs: [
        {
            moda: '',
            type_unit: '',
            type: 'vendor' as const,
            vendor_id: '',
            vendor_plate_number: '',
            vendor_driver_name: '',
            fleet_id: '',
            driver_id: '',
            description: '',
            order_cost_details: [
                { name: '', amount: 0, description: '' },
            ],
        }
    ],
    attachments: [],
});

// SLA input logic:
// - ETD: date only (stored as 00:00)
// - SLA: either "day" (number) or "hour" (time duration within < 1 day)
// - ETA (eta_est): disabled and auto-filled = ETD + SLA offset
const slaType = ref<'day' | 'hour'>('day');
const slaDays = ref<number | ''>('');
const slaTime = ref<number | ''>(''); // Hours when slaType === 'hour'

const pad2 = (n: number) => String(n).padStart(2, '0');

const toDateTimeLocal = (d: Date) => {
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}T${pad2(d.getHours())}:${pad2(d.getMinutes())}`;
};

const recalcEtaEst = () => {
    if (!form.etd_est) {
        form.eta_est = '';
        return;
    }

    const etdDate = new Date(`${form.etd_est}T00:00:00`);
    if (Number.isNaN(etdDate.getTime())) {
        form.eta_est = '';
        return;
    }

    if (slaType.value === 'day') {
        if (slaDays.value === '' || slaDays.value === null || slaDays.value === undefined) {
            form.eta_est = '';
            return;
        }
        const days = Number(slaDays.value);
        if (!Number.isFinite(days) || days < 0) {
            form.eta_est = '';
            return;
        }

        // day SLA uses midnight time (ETA = ETD + N days at 00:00)
        const etaDate = new Date(etdDate.getTime() + days * 24 * 60 * 60 * 1000);
        etaDate.setHours(0, 0, 0, 0);
        form.eta_est = toDateTimeLocal(etaDate);
        return;
    }

    // hour mode
    if (slaTime.value === '' || slaTime.value === null || slaTime.value === undefined) {
        form.eta_est = '';
        return;
    }
    const hours = Number(slaTime.value);
    if (!Number.isFinite(hours) || hours < 0) {
        form.eta_est = '';
        return;
    }
    const etaDate = new Date(etdDate.getTime() + hours * 60 * 60 * 1000);
    form.eta_est = toDateTimeLocal(etaDate);
};

// Auto-switch: when user inputs SLA day < 1, switch to hour mode
watch(slaDays, (v) => {
    if (slaType.value !== 'day') return;
    if (v === '' || v === null || v === undefined) return;
    const days = Number(v);
    if (!Number.isFinite(days)) return;
    if (days > 0 && days < 1) {
        slaTime.value = Math.round(days * 24 * 10) / 10;
        slaType.value = 'hour';
    }
});

watch([() => form.etd_est, slaType, slaDays, slaTime], recalcEtaEst);

const routeTypeOptions = [
    { value: 'one_way', label: 'One Way' },
    { value: 'round_trip', label: 'Round Trip (PP)' },
    { value: 'daily', label: 'Daily' },
];

const isGeneratingOrderNumber = ref(false);

// Price List Dialog State
const showPriceListDialog = ref(false);
const selectedVendorForPriceList = ref<Vendor | null>(null);
const vendorPriceLists = ref<PriceListVendor[]>([]);
const isLoadingPriceLists = ref(false);

// Computed properties for selected entities
const selectedCustomer = computed(() => {
    if (!form.customer_id) return null;
    return props.customers.find(customer => customer.id === parseInt(form.customer_id));
});

const selectedConsignee = computed(() => {
    if (!form.consignee_id) return null;
    return props.consignees.find(consignee => consignee.id === parseInt(form.consignee_id));
});

const addOrderCost = () => {
    (form.order_costs as OrderCost[]).push({
        moda: '',
        type_unit: '',
        type: 'vendor' as const,
        vendor_id: '',
        vendor_plate_number: '',
        vendor_driver_name: '',
        fleet_id: '',
        driver_id: '',
        description: '',
        order_cost_details: [
            { name: '', amount: 0, description: '' },
        ],
    });
};

const removeOrderCost = (index: number) => {
    // Prevent removing the first default cost
    if (index === 0) return;
    (form.order_costs as OrderCost[]).splice(index, 1);
};

const addCostDetail = (costIndex: number) => {
    (form.order_costs as OrderCost[])[costIndex].order_cost_details.push({
        name: '',
        amount: 0,
        description: '',
    });
};

const removeCostDetail = (costIndex: number, detailIndex: number) => {
    (form.order_costs as OrderCost[])[costIndex].order_cost_details.splice(detailIndex, 1);
};

const addAttachment = () => {
    (form.attachments as OrderAttachment[]).push({
        file: null,
        original_name: '',
        type: 'document',
        description: '',
    });
};

const removeAttachment = (index: number) => {
    (form.attachments as OrderAttachment[]).splice(index, 1);
};

// Price List Dialog Functions
const openPriceListDialog = async (vendorId: string) => {
    const vendor = props.vendors.find(v => v.id === parseInt(vendorId));
    if (!vendor) return;
    
    selectedVendorForPriceList.value = vendor;
    vendorPriceLists.value = [];
    isLoadingPriceLists.value = true;
    showPriceListDialog.value = true;
    
    try {
        const response = await fetch(route('vendors.show', vendor.id), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        
        if (response.ok) {
            const result = await response.json();
            if (result.vendor?.price_lists) {
                vendorPriceLists.value = result.vendor.price_lists;
            } else if (result.price_lists) {
                vendorPriceLists.value = result.price_lists;
            }
        }
    } catch (error) {
        console.error('Error fetching price lists:', error);
    } finally {
        isLoadingPriceLists.value = false;
    }
};

const closePriceListDialog = () => {
    showPriceListDialog.value = false;
    selectedVendorForPriceList.value = null;
    vendorPriceLists.value = [];
};

const handleFileChange = (event: Event, index: number) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    
    if (file) {
        const attachment = (form.attachments as OrderAttachment[])[index];
        attachment.file = file;
        attachment.original_name = file.name;
        
        // Auto-detect file type based on extension
        const extension = file.name.split('.').pop()?.toLowerCase();
        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(extension || '')) {
            attachment.type = 'image';
        } else if (['mp4', 'avi', 'mov', 'wmv', 'flv'].includes(extension || '')) {
            attachment.type = 'video';
        } else {
            attachment.type = 'document';
        }
    }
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

const moneyInt = (value: unknown): number => {
    if (value === null || value === undefined || value === '') return 0;
    if (typeof value === 'number') return Number.isFinite(value) ? Math.round(value) : 0;
    const n = Number(String(value).replace(/\s/g, ''));
    return Number.isFinite(n) ? Math.round(n) : 0;
};

const getCostTotal = (orderCost: OrderCost) => {
    return orderCost.order_cost_details.reduce((total, detail) => total + moneyInt(detail.amount), 0);
};

const getGrandTotal = () => {
    return (form.order_costs as OrderCost[]).reduce((total, orderCost) => {
        return total + getCostTotal(orderCost);
    }, 0);
};

const getMarginAmount = () => {
    const grandTotal = getGrandTotal();
    const salesAmount = moneyInt(form.sales_amount);
    return salesAmount - grandTotal;
};

const getMarginPercentage = () => {
    const grandTotal = getGrandTotal();
    if (grandTotal === 0) return 0;
    const marginAmount = getMarginAmount();
    return (marginAmount / grandTotal) * 100;
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const getError = (key: string) => {
    return (form.errors as any)[key];
};

const generateOrderNumber = async () => {
    isGeneratingOrderNumber.value = true;
    try {
        const response = await fetch(route('api.orders.generate-order-number'), {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json',
            },
        });
        
        if (response.ok) {
            const data = await response.json();
            form.order_number = data.order_number;
        } else {
            // Fallback if API fails
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
            form.order_number = `ORD-${year}${month}${day}-${random}`;
        }
    } catch (e) {
        // Fallback if API fails
        console.error(e);
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
        form.order_number = `ORD-${year}${month}${day}-${random}`;
    } finally {
        isGeneratingOrderNumber.value = false;
    }
};

const submit = () => {
    form.post(route('orders.store'));
};

// Generate order number on component mount
generateOrderNumber();
</script>

<template>
    <Head title="Create Order" />
    
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-blue-900 to-indigo-900">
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
                        <h1 class="text-3xl font-bold text-white mb-2">Create New Order</h1>
                        <p class="text-blue-200 text-sm">Fill in the details below to create a new order</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-8 p-8 bg-gradient-to-br from-gray-50 via-blue-50/30 to-indigo-50/30 min-h-screen">

            <form @submit.prevent="submit" class="space-y-8">
                <!-- Error Summary -->
                <div v-if="Object.keys(form.errors).length > 0" class="bg-red-50 border border-red-200 rounded-xl p-6 shadow-lg">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                                <span class="text-red-600 font-bold">!</span>
                            </div>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-red-800 mb-2">Please fix the following errors:</h3>
                            <ul class="space-y-1">
                                <li v-for="(error, field) in form.errors" :key="field" class="text-sm text-red-700 flex items-center">
                                    <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                    {{ error }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Basic Information -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-blue-500/10 hover:shadow-2xl hover:shadow-blue-500/20 transition-all duration-500 hover:-translate-y-1">
                    <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <Package class="h-5 w-5 text-blue-600" />
                            </div>
                            <span>Basic Information</span>
                        </CardTitle>
                        <CardDescription class="text-gray-600 mt-2">
                            Enter the basic details for this order
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6 p-8">
                        <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                            <div class="space-y-3">
                                <Label for="order_number" class="text-sm font-semibold text-gray-700 flex items-center">
                                    <Package class="h-4 w-4 mr-2 text-blue-500" />
                                    Order Number
                                </Label>
                                <Input
                                    id="order_number"
                                    v-model="form.order_number"
                                    type="text"
                                    placeholder="Order number will be generated automatically"
                                    class="transition-all duration-300 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 hover:border-gray-300"
                                    :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.order_number }"
                                    readonly
                                />
                                <p v-if="form.errors.order_number" class="text-sm text-red-600 flex items-center animate-pulse">
                                    <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                    {{ form.errors.order_number }}
                                </p>
                            </div>
                            
                        </div>

                        <div class="space-y-3">
                            <Label for="description" class="text-sm font-semibold text-gray-700 flex items-center">
                                <FileText class="h-4 w-4 mr-2 text-blue-500" />
                                Description
                            </Label>
                            <Textarea
                                id="description"
                                v-model="form.description"
                                placeholder="Enter order description..."
                                :rows="4"
                                class="transition-all duration-300 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 hover:border-gray-300 resize-none"
                                :class="form.errors.description ? 'border-red-500 focus:ring-red-500/20' : ''"
                            />
                            <p v-if="form.errors.description" class="text-sm text-red-600 flex items-center">
                                <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Customer & Consignee Information -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-green-500/10 hover:shadow-2xl hover:shadow-green-500/20 transition-all duration-500 hover:-translate-y-1">
                    <CardHeader class="bg-gradient-to-r from-green-50 to-emerald-50 border-b border-green-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-green-100 rounded-lg">
                                <User class="h-5 w-5 text-green-600" />
                            </div>
                            <span>Customer & Consignee</span>
                        </CardTitle>
                        <CardDescription class="text-gray-600 mt-2">
                            Select customer and consignee for this order
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6 p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-3">
                                <Label for="customer_id" class="text-sm font-semibold text-gray-700 flex items-center">
                                    <User class="h-4 w-4 mr-2 text-green-500" />
                                    Customer *
                                </Label>
                                <select
                                    id="customer_id"
                                    v-model="form.customer_id"
                                    class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-green-500/20 focus:border-green-500 hover:border-gray-300"
                                    :class="form.errors.customer_id ? 'border-red-500 focus:ring-red-500/20' : ''"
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
                                <div v-if="selectedCustomer" class="mt-4 p-5 bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200/50 rounded-xl shadow-sm">
                                    <div class="flex items-start space-x-4">
                                        <div class="flex-shrink-0">
                                            <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center shadow-sm">
                                                <User class="h-6 w-6 text-green-600" />
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-base font-semibold text-gray-900 mb-2">{{ selectedCustomer.name }}</h4>
                                            <div class="space-y-2">
                                                <p class="text-sm text-gray-700 flex items-center">
                                                    <MapPin class="h-4 w-4 mr-2 text-green-500" />
                                                    {{ selectedCustomer.address }}, {{ selectedCustomer.city }}
                                                </p>
                                                <p class="text-sm text-gray-700 flex items-center">
                                                    <User class="h-4 w-4 mr-2 text-green-500" />
                                                    {{ selectedCustomer.pic_name }} ({{ selectedCustomer.pic_phone }})
                                                </p>
                                                <p class="text-sm text-gray-700 flex items-center">
                                                    <Package class="h-4 w-4 mr-2 text-green-500" />
                                                    {{ selectedCustomer.phone }} • {{ selectedCustomer.email }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="space-y-3">
                                <Label for="consignee_id" class="text-sm font-semibold text-gray-700 flex items-center">
                                    <Building2 class="h-4 w-4 mr-2 text-green-500" />
                                    Consignee
                                </Label>
                                <select
                                    id="consignee_id"
                                    v-model="form.consignee_id"
                                    class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-green-500/20 focus:border-green-500 hover:border-gray-300"
                                    :class="form.errors.consignee_id ? 'border-red-500 focus:ring-red-500/20' : ''"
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
                                            <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full flex items-center justify-center shadow-sm">
                                                <Building2 class="h-6 w-6 text-emerald-600" />
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-base font-semibold text-gray-900 mb-2">{{ selectedConsignee.company }}</h4>
                                            <div class="space-y-2">
                                                <p class="text-sm text-gray-700 flex items-center">
                                                    <MapPin class="h-4 w-4 mr-2 text-emerald-500" />
                                                    {{ selectedConsignee.address }}, {{ selectedConsignee.city }}
                                                </p>
                                                <p class="text-sm text-gray-700 flex items-center">
                                                    <User class="h-4 w-4 mr-2 text-emerald-500" />
                                                    {{ selectedConsignee.pic }} ({{ selectedConsignee.title_pic }})
                                                </p>
                                                <p class="text-sm text-gray-700 flex items-center">
                                                    <Package class="h-4 w-4 mr-2 text-emerald-500" />
                                                    {{ selectedConsignee.phone }} • {{ selectedConsignee.email }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Industry Sector & Route Information -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-purple-500/10 hover:shadow-2xl hover:shadow-purple-500/20 transition-all duration-500 hover:-translate-y-1">
                    <CardHeader class="bg-gradient-to-r from-purple-50 to-violet-50 border-b border-purple-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-purple-100 rounded-lg">
                                <Building2 class="h-5 w-5 text-purple-600" />
                            </div>
                            <span>Industry Sector & Route</span>
                        </CardTitle>
                        <CardDescription class="text-gray-600 mt-2">
                            Select industry sector and specify route details
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6 p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-3">
                                <Label for="industry_sector_id" class="text-sm font-semibold text-gray-700 flex items-center">
                                    <Building2 class="h-4 w-4 mr-2 text-purple-500" />
                                    Industry Sector *
                                </Label>
                                <select
                                    id="industry_sector_id"
                                    v-model="form.industry_sector_id"
                                    class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500 hover:border-gray-300"
                                    :class="form.errors.industry_sector_id ? 'border-red-500 focus:ring-red-500/20' : ''"
                                >
                                    <option value="">Select industry sector</option>
                                    <option 
                                        v-for="sector in industrySectors" 
                                        :key="sector.id" 
                                        :value="sector.id.toString()"
                                    >
                                        {{ sector.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.industry_sector_id" class="text-sm text-red-600 flex items-center">
                                    <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                    {{ form.errors.industry_sector_id }}
                                </p>
                            </div>
                            
                            <div class="space-y-3">
                                <Label for="industry_sector_notes" class="text-sm font-semibold text-gray-700 flex items-center">
                                    <FileText class="h-4 w-4 mr-2 text-purple-500" />
                                    Industry Sector Notes
                                </Label>
                                <Input
                                    id="industry_sector_notes"
                                    v-model="form.industry_sector_notes"
                                    type="text"
                                    placeholder="Additional notes for industry sector"
                                    class="h-12 transition-all duration-300 focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500 hover:border-gray-300"
                                    :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.industry_sector_notes }"
                                />
                                <p v-if="form.errors.industry_sector_notes" class="text-sm text-red-600 flex items-center">
                                    <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                    {{ form.errors.industry_sector_notes }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="route_type">Route Type *</Label>
                                <select
                                    id="route_type"
                                    v-model="form.route_type"
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    :class="form.errors.route_type ? 'border-red-500' : ''"
                                >
                                    <option 
                                        v-for="option in routeTypeOptions" 
                                        :key="option.value" 
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>
                                <p v-if="form.errors.route_type" class="text-sm text-red-600">
                                    {{ form.errors.route_type }}
                                </p>
                            </div>
                            
                            <div class="space-y-2">
                                <Label for="route_notes">Route Notes</Label>
                                <Input
                                    id="route_notes"
                                    v-model="form.route_notes"
                                    type="text"
                                    placeholder="Additional notes for route"
                                    :class="form.errors.route_notes ? 'border-red-500' : ''"
                                />
                                <p v-if="form.errors.route_notes" class="text-sm text-red-600">
                                    {{ form.errors.route_notes }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="load">Goods *</Label>
                                <Input
                                    id="load"
                                    v-model="form.load"
                                    type="text"
                                    placeholder="Enter goods type (e.g., General Cargo, Container, etc.)"
                                    :class="form.errors.load ? 'border-red-500' : ''"
                                />
                                <p v-if="form.errors.load" class="text-sm text-red-600">
                                    {{ form.errors.load }}
                                </p>
                            </div>
                            
                            <div class="space-y-2">
                                <Label for="load_notes">Goods Notes</Label>
                                <Textarea
                                    id="load_notes"
                                    v-model="form.load_notes"
                                    placeholder="Additional notes for goods"
                                    :rows="3"
                                    :class="form.errors.load_notes ? 'border-red-500' : ''"
                                />
                                <p v-if="form.errors.load_notes" class="text-sm text-red-600">
                                    {{ form.errors.load_notes }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Schedule & Location Information -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-orange-500/10 hover:shadow-2xl hover:shadow-orange-500/20 transition-all duration-500 hover:-translate-y-1">
                    <CardHeader class="bg-gradient-to-r from-orange-50 to-amber-50 border-b border-orange-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-orange-100 rounded-lg">
                                <Calendar class="h-5 w-5 text-orange-600" />
                            </div>
                            <span>Schedule & Location</span>
                        </CardTitle>
                        <CardDescription class="text-gray-600 mt-2">
                            Set the schedule and location details for this order
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Row 1: ETD + ETA -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="etd_est">ETD *</Label>
                                <Input
                                    id="etd_est"
                                    v-model="form.etd_est"
                                    type="date"
                                    :class="{ 'border-red-500': form.errors.etd_est }"
                                />
                                <p v-if="form.errors.etd_est" class="text-sm text-red-600">
                                    {{ form.errors.etd_est }}
                                </p>
                            </div>

                            <div class="space-y-2">
                                <Label for="eta_est">ETA (Auto)</Label>
                                <Input
                                    id="eta_est"
                                    v-model="form.eta_est"
                                    type="datetime-local"
                                    disabled
                                    :class="{ 'border-red-500': form.errors.eta_est }"
                                />
                                <p v-if="form.errors.eta_est" class="text-sm text-red-600">
                                    {{ form.errors.eta_est }}
                                </p>
                            </div>
                        </div>

                        <!-- Row 2: SLA type + SLA value -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label>SLA Type</Label>
                                <div class="grid grid-cols-2 gap-2">
                                    <Button
                                        type="button"
                                        :variant="slaType === 'day' ? 'default' : 'outline'"
                                        @click="slaType = 'day'"
                                        class="h-10"
                                    >
                                        Day
                                    </Button>
                                    <Button
                                        type="button"
                                        :variant="slaType === 'hour' ? 'default' : 'outline'"
                                        @click="slaType = 'hour'"
                                        class="h-10"
                                    >
                                        Hour
                                    </Button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <template v-if="slaType === 'day'">
                                    <Label for="sla_days">Jumlah Hari *</Label>
                                    <Input
                                        id="sla_days"
                                        v-model.number="slaDays"
                                        type="number"
                                        min="0"
                                        step="0.1"
                                        placeholder="Contoh: 2,5"
                                    />
                                </template>
                                <template v-else>
                                    <Label for="sla_time">Jumlah Jam *</Label>
                                    <Input
                                        id="sla_time"
                                        v-model.number="slaTime"
                                        type="number"
                                        min="0"
                                        step="0.5"
                                        placeholder="Contoh: 5"
                                    />
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                            <div class="space-y-2">
                                <Label for="origin">Origin Location *</Label>
                                <Input
                                    id="origin"
                                    v-model="form.origin"
                                    type="text"
                                    placeholder="e.g., Jakarta"
                                    :class="form.errors.origin ? 'border-red-500' : ''"
                                />
                                <p v-if="form.errors.origin" class="text-sm text-red-600">
                                    {{ form.errors.origin }}
                                </p>
                            </div>
                            
                            <div class="space-y-2">
                                <Label for="destination">Destination Location *</Label>
                                <Input
                                    id="destination"
                                    v-model="form.destination"
                                    type="text"
                                    placeholder="e.g., Surabaya"
                                    :class="form.errors.destination ? 'border-red-500' : ''"
                                />
                                <p v-if="form.errors.destination" class="text-sm text-red-600">
                                    {{ form.errors.destination }}
                                </p>
                            </div>
                        </div>

                    </CardContent>
                </Card>


                <!-- Cost Information -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-emerald-500/10 hover:shadow-2xl hover:shadow-emerald-500/20 transition-all duration-500 hover:-translate-y-1">
                    <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-emerald-100 rounded-lg">
                                <DollarSign class="h-5 w-5 text-emerald-600" />
                            </div>
                            <span>Cost Information</span>
                        </CardTitle>
                        <CardDescription class="text-gray-600 mt-2">
                            Add order costs and cost details for this order
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-800">Order Costs</h3>
                            <Button type="button" @click="addOrderCost" variant="outline" size="sm"
                                class="bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 transition-all duration-300 hover:scale-105">
                                <Plus class="h-4 w-4 mr-2" />
                                Add Cost
                            </Button>
                        </div>

                        <div v-for="(orderCost, costIndex) in (form.order_costs as OrderCost[])" :key="costIndex" class="bg-white/60 backdrop-blur-sm border border-emerald-200/50 rounded-xl p-6 space-y-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full flex items-center justify-center">
                                        <span class="text-sm font-semibold text-emerald-600">{{ costIndex + 1 }}</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <h4 class="font-semibold text-gray-900">Cost #{{ costIndex + 1 }}</h4>
                                        <span v-if="costIndex === 0" class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-medium rounded-full">
                                            Default Cost
                                        </span>
                                    </div>
                                </div>
                                <Button v-if="costIndex > 0" type="button" @click="removeOrderCost(costIndex)" variant="outline" size="sm"
                                    class="bg-red-50 border-red-200 text-red-600 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105">
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                                <div v-else class="w-8 h-8 flex items-center justify-center">
                                    <span class="text-xs text-gray-400 font-medium">Required</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label :for="`moda_${costIndex}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <Truck class="h-4 w-4 mr-2 text-emerald-500" />
                                        Moda *
                                    </Label>
                                    <select
                                        :id="`moda_${costIndex}`"
                                        v-model="orderCost.moda"
                                        class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.moda`) }"
                                    >
                                        <option value="">Select Moda</option>
                                        <option value="land">Land</option>
                                        <option value="sea">Sea</option>
                                        <option value="air">Air</option>
                                    </select>
                                    <p v-if="getError(`order_costs.${costIndex}.moda`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.moda`) }}
                                    </p>
                                </div>

                                <div class="space-y-2">
                                    <Label :for="`type_unit_${costIndex}`">Type Unit</Label>
                                    <Input
                                        :id="`type_unit_${costIndex}`"
                                        v-model="orderCost.type_unit"
                                        type="text"
                                        placeholder="e.g., CDD LONG, CDD STANDARD, FUSO, TRONTON"
                                    />
                                    <p v-if="getError(`order_costs.${costIndex}.type_unit`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.type_unit`) }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label :for="`type_${costIndex}`">Type *</Label>
                                    <select
                                        :id="`type_${costIndex}`"
                                        v-model="orderCost.type"
                                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <option value="vendor">Vendor</option>
                                        <option value="fleet">AHP</option>
                                    </select>
                                </div>

                                <div class="space-y-2" v-if="orderCost.type === 'vendor'">
                                    <Label :for="`vendor_id_${costIndex}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <Building2 class="h-4 w-4 mr-2 text-emerald-500" />
                                        Vendor *
                                    </Label>
                                    <select
                                        :id="`vendor_id_${costIndex}`"
                                        v-model="orderCost.vendor_id"
                                        class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.vendor_id`) }"
                                    >
                                        <option value="">Select vendor</option>
                                        <option 
                                            v-for="vendor in vendors" 
                                            :key="vendor.id" 
                                            :value="vendor.id.toString()"
                                        >
                                            {{ vendor.company }}
                                        </option>
                                    </select>
                                    <p v-if="getError(`order_costs.${costIndex}.vendor_id`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.vendor_id`) }}
                                    </p>
                                </div>

                                <div class="space-y-2" v-if="orderCost.type === 'vendor'">
                                    <Label :for="`vendor_plate_number_${costIndex}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <Truck class="h-4 w-4 mr-2 text-emerald-500" />
                                        Plate Number *
                                    </Label>
                                    <Input
                                        :id="`vendor_plate_number_${costIndex}`"
                                        v-model="orderCost.vendor_plate_number"
                                        type="text"
                                        placeholder="e.g., B 1234 ABC"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.vendor_plate_number`) }"
                                    />
                                    <p v-if="getError(`order_costs.${costIndex}.vendor_plate_number`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.vendor_plate_number`) }}
                                    </p>
                                </div>

                                <div class="space-y-2" v-if="orderCost.type === 'vendor'">
                                    <Label :for="`vendor_driver_name_${costIndex}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <User class="h-4 w-4 mr-2 text-emerald-500" />
                                        Driver *
                                    </Label>
                                    <Input
                                        :id="`vendor_driver_name_${costIndex}`"
                                        v-model="orderCost.vendor_driver_name"
                                        type="text"
                                        placeholder="Driver name"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.vendor_driver_name`) }"
                                    />
                                    <p v-if="getError(`order_costs.${costIndex}.vendor_driver_name`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.vendor_driver_name`) }}
                                    </p>
                                </div>

                                <div class="space-y-2" v-if="orderCost.type === 'fleet'">
                                    <Label :for="`fleet_id_${costIndex}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <Truck class="h-4 w-4 mr-2 text-emerald-500" />
                                        Fleet *
                                    </Label>
                                    <select
                                        :id="`fleet_id_${costIndex}`"
                                        v-model="orderCost.fleet_id"
                                        class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.fleet_id`) }"
                                    >
                                        <option value="">Select fleet</option>
                                        <option 
                                            v-for="fleet in fleets" 
                                            :key="fleet.id" 
                                            :value="fleet.id.toString()"
                                        >
                                            {{ fleet.plate_number }} ({{ fleet.fleet_type.name }})
                                        </option>
                                    </select>
                                    <p v-if="getError(`order_costs.${costIndex}.fleet_id`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.fleet_id`) }}
                                    </p>
                                </div>

                                <div class="space-y-2" v-if="orderCost.type === 'fleet'">
                                    <Label :for="`driver_id_${costIndex}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <User class="h-4 w-4 mr-2 text-emerald-500" />
                                        Driver *
                                    </Label>
                                    <select
                                        :id="`driver_id_${costIndex}`"
                                        v-model="orderCost.driver_id"
                                        class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.driver_id`) }"
                                    >
                                        <option value="">Select driver</option>
                                        <option 
                                            v-for="driver in drivers" 
                                            :key="driver.id" 
                                            :value="driver.id.toString()"
                                        >
                                            {{ driver.name }} ({{ driver.license_number }})
                                        </option>
                                    </select>
                                    <p v-if="getError(`order_costs.${costIndex}.driver_id`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`order_costs.${costIndex}.driver_id`) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Vendor Information Summary -->
                            <div v-if="orderCost.type === 'vendor' && orderCost.vendor_id" class="mt-3 p-4 bg-purple-50 border border-purple-200 rounded-lg">
                                <div v-if="vendors.find(v => v.id === parseInt(orderCost.vendor_id))" class="flex items-start space-x-3">
                                    <div class="flex-shrink-0">
                                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                                            <Truck class="h-4 w-4 text-purple-600" />
                                        </div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-2">
                                            <h4 class="text-sm font-medium text-gray-900">
                                                {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.company }}
                                            </h4>
                                            <Button
                                                type="button"
                                                @click="openPriceListDialog(orderCost.vendor_id)"
                                                variant="outline"
                                                size="sm"
                                                class="h-7 px-3 text-xs border-purple-300 hover:bg-purple-100 hover:border-purple-400"
                                            >
                                                <List class="h-3 w-3 mr-1" />
                                                View Price Lists
                                            </Button>
                                        </div>
                                        <div class="mt-2 space-y-1">
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <Building2 class="h-3 w-3 mr-1" />
                                                {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.type === 'pt' ? 'Perseroan Terbatas (PT)' : 'Perorangan/CV' }}
                                            </p>
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <MapPin class="h-3 w-3 mr-1" />
                                                {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.address }}, {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.city }}
                                            </p>
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <User class="h-3 w-3 mr-1" />
                                                {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.pic }} ({{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.title_pic }})
                                            </p>
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <Package class="h-3 w-3 mr-1" />
                                                {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.phone }}
                                            </p>
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <Truck class="h-3 w-3 mr-1" />
                                                {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.moda }} - {{ vendors.find(v => v.id === parseInt(orderCost.vendor_id))?.fleet }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Fleet Information Summary -->
                            <div v-if="orderCost.type === 'fleet' && orderCost.fleet_id" class="mt-3 p-4 bg-orange-50 border border-orange-200 rounded-lg">
                                <div v-if="fleets.find(f => f.id === parseInt(orderCost.fleet_id))" class="flex items-start space-x-3">
                                    <div class="flex-shrink-0">
                                        <div class="w-8 h-8 bg-orange-100 rounded-full flex items-center justify-center">
                                            <Truck class="h-4 w-4 text-orange-600" />
                                        </div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-medium text-gray-900">
                                            {{ fleets.find(f => f.id === parseInt(orderCost.fleet_id))?.plate_number }}
                                        </h4>
                                        <div class="mt-2 space-y-1">
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <Package class="h-3 w-3 mr-1" />
                                                {{ fleets.find(f => f.id === parseInt(orderCost.fleet_id))?.fleet_type.name }}
                                            </p>
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <Package class="h-3 w-3 mr-1" />
                                                Capacity: {{ fleets.find(f => f.id === parseInt(orderCost.fleet_id))?.capacity }} tons
                                            </p>
                                            <p class="text-xs text-gray-600 flex items-center">
                                                <Truck class="h-3 w-3 mr-1" />
                                                Status: {{ fleets.find(f => f.id === parseInt(orderCost.fleet_id))?.status }}
                                            </p>
                                            <p v-if="orderCost.driver_id && drivers.find(d => d.id === parseInt(orderCost.driver_id))" class="text-xs text-gray-600 flex items-center">
                                                <User class="h-3 w-3 mr-1" />
                                                Driver: {{ drivers.find(d => d.id === parseInt(orderCost.driver_id))?.name }} ({{ drivers.find(d => d.id === parseInt(orderCost.driver_id))?.license_number }})
                                            </p>
                                            <p v-if="orderCost.driver_id && drivers.find(d => d.id === parseInt(orderCost.driver_id))" class="text-xs text-gray-600 flex items-center">
                                                <Package class="h-3 w-3 mr-1" />
                                                Phone: {{ drivers.find(d => d.id === parseInt(orderCost.driver_id))?.phone }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label :for="`description_${costIndex}`">Description</Label>
                                <Textarea
                                    :id="`description_${costIndex}`"
                                    v-model="orderCost.description"
                                    placeholder="Additional description for this cost"
                                    :rows="2"
                                />
                            </div>

                            <!-- Cost Details Section -->
                            <div class="border-t pt-4">
                                <div class="flex items-center justify-between mb-6">
                                    <h5 class="font-semibold text-gray-800 flex items-center">
                                        <FileText class="h-4 w-4 mr-2 text-emerald-500" />
                                        Cost Details
                                    </h5>
                                    <Button type="button" @click="addCostDetail(costIndex)" variant="outline" size="sm"
                                        class="bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 transition-all duration-300 hover:scale-105">
                                        <Plus class="h-4 w-4 mr-2" />
                                        Add Detail
                                    </Button>
                                </div>

                                <div class="space-y-4">
                                    <div v-for="(detail, detailIndex) in orderCost.order_cost_details" :key="detailIndex" class="p-4 bg-white/50 rounded-lg border border-emerald-100/50">
                                        <div class="flex items-center space-x-3 mb-3">
                                            <div class="flex-1">
                                                <select
                                                    v-model="detail.name"
                                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                                    :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.order_cost_details.${detailIndex}.name`) }"
                                                >
                                                    <option value="">Pilih cost name</option>
                                                    <option value="Uang Jalan">Uang Jalan</option>
                                                    <option value="Pelabuhan">Pelabuhan</option>
                                                    <option value="Lain - lain">Lain - lain</option>
                                                </select>
                                                <p v-if="getError(`order_costs.${costIndex}.order_cost_details.${detailIndex}.name`)" class="text-xs text-red-600 flex items-center mt-1 animate-pulse">
                                                    <span class="w-1 h-1 bg-red-500 rounded-full mr-1"></span>
                                                    {{ getError(`order_costs.${costIndex}.order_cost_details.${detailIndex}.name`) }}
                                                </p>
                                            </div>
                                            <div class="w-36">
                                                <Input
                                                    v-model.number="detail.amount"
                                                    type="number"
                                                    placeholder="Amount"
                                                    min="0"
                                                    class="transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                                    :class="{ 'border-red-500 focus:ring-red-500/20': getError(`order_costs.${costIndex}.order_cost_details.${detailIndex}.amount`) }"
                                                />
                                                <p v-if="getError(`order_costs.${costIndex}.order_cost_details.${detailIndex}.amount`)" class="text-xs text-red-600 flex items-center mt-1 animate-pulse">
                                                    <span class="w-1 h-1 bg-red-500 rounded-full mr-1"></span>
                                                    {{ getError(`order_costs.${costIndex}.order_cost_details.${detailIndex}.amount`) }}
                                                </p>
                                            </div>
                                            <div class="flex-1">
                                                <Input
                                                    v-model="detail.description"
                                                    placeholder="Description (optional)"
                                                    class="transition-all duration-300 focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 hover:border-gray-300"
                                                />
                                            </div>
                                            <Button type="button" @click="removeCostDetail(costIndex, detailIndex)" variant="outline" size="sm"
                                                class="bg-red-50 border-red-200 text-red-600 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105">
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Cost Total -->
                                <div class="border-t border-emerald-200/50 pt-4 mt-6">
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

                        <!-- Grand Total -->
                        <div v-if="form.order_costs.length > 0" class="border-t border-emerald-200/50 pt-8 mt-8">
                            <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/50 rounded-xl p-6 shadow-lg">
                                <div class="flex justify-between items-center">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-12 h-12 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full flex items-center justify-center">
                                            <DollarSign class="h-6 w-6 text-emerald-600" />
                                        </div>
                                        <div>
                                            <span class="text-xl font-bold text-gray-900">Grand Total</span>
                                            <p class="text-sm text-gray-600">
                                                Total dari {{ form.order_costs.length }} cost(s)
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
                            Set the sales amount based on cost analysis
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6 p-8">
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

                            <!-- Markup/Markdown Percentage -->
                            <div v-if="form.order_costs.length > 0 && getGrandTotal() > 0" class="space-y-4">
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
                    </CardContent>
                </Card>

                <!-- Attachments Section -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-rose-500/10 hover:shadow-2xl hover:shadow-rose-500/20 transition-all duration-500 hover:-translate-y-1">
                    <CardHeader class="bg-gradient-to-r from-rose-50 to-pink-50 border-b border-rose-100/50">
                        <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                            <div class="p-2 bg-rose-100 rounded-lg">
                                <FileText class="h-5 w-5 text-rose-600" />
                            </div>
                            <span>Attachments (Optional)</span>
                        </CardTitle>
                        <CardDescription class="text-gray-600 mt-2">
                            Upload files related to this order
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-800">Order Attachments</h3>
                            <Button type="button" @click="addAttachment" variant="outline" size="sm"
                                class="bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100 hover:border-rose-300 transition-all duration-300 hover:scale-105">
                                <Plus class="h-4 w-4 mr-2" />
                                Add Attachment
                            </Button>
                        </div>

                        <div v-if="form.attachments.length === 0" class="text-center py-12 text-gray-500">
                            <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-br from-rose-100 to-pink-100 rounded-full flex items-center justify-center">
                                <Upload class="h-10 w-10 text-rose-400" />
                            </div>
                            <h4 class="text-lg font-medium text-gray-700 mb-2">No attachments added yet</h4>
                            <p class="text-gray-500">Click "Add Attachment" to upload files related to your order.</p>
                        </div>

                        <div v-for="(attachment, index) in (form.attachments as OrderAttachment[])" :key="index" class="bg-white/60 backdrop-blur-sm border border-rose-200/50 rounded-xl p-6 space-y-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-gradient-to-br from-rose-100 to-pink-100 rounded-full flex items-center justify-center">
                                        <span class="text-sm font-semibold text-rose-600">{{ index + 1 }}</span>
                                    </div>
                                    <h4 class="font-semibold text-gray-900">Attachment #{{ index + 1 }}</h4>
                                </div>
                                <Button type="button" @click="removeAttachment(index)" variant="outline" size="sm"
                                    class="bg-red-50 border-red-200 text-red-600 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105">
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-3">
                                    <Label :for="`file_${index}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <Upload class="h-4 w-4 mr-2 text-rose-500" />
                                        File *
                                    </Label>
                                    <Input
                                        :id="`file_${index}`"
                                        type="file"
                                        @change="handleFileChange($event, index)"
                                        accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.txt"
                                        class="transition-all duration-300 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 hover:border-gray-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`attachments.${index}.file`) }"
                                    />
                                    <p v-if="attachment.original_name" class="text-sm text-green-600 flex items-center">
                                        <span class="mr-2">{{ getFileIcon(attachment.type) }}</span>
                                        {{ attachment.original_name }}
                                    </p>
                                    <p v-if="getError(`attachments.${index}.file`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`attachments.${index}.file`) }}
                                    </p>
                                </div>

                                <div class="space-y-3">
                                    <Label :for="`type_${index}`" class="text-sm font-semibold text-gray-700 flex items-center">
                                        <FileText class="h-4 w-4 mr-2 text-rose-500" />
                                        File Type
                                    </Label>
                                    <select
                                        :id="`type_${index}`"
                                        v-model="attachment.type"
                                        class="flex h-12 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm transition-all duration-300 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 hover:border-gray-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': getError(`attachments.${index}.type`) }"
                                    >
                                        <option value="image">Image</option>
                                        <option value="video">Video</option>
                                        <option value="document">Document</option>
                                    </select>
                                    <p v-if="getError(`attachments.${index}.type`)" class="text-sm text-red-600 flex items-center animate-pulse">
                                        <span class="w-1 h-1 bg-red-500 rounded-full mr-2"></span>
                                        {{ getError(`attachments.${index}.type`) }}
                                    </p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label :for="`description_${index}`">Description</Label>
                                <Textarea
                                    :id="`description_${index}`"
                                    v-model="attachment.description"
                                    placeholder="Describe this attachment (optional)"
                                    :rows="2"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-4 pt-8">
                    <Link :href="route('orders.index')">
                        <Button type="button" variant="outline" class="px-8 py-3 bg-white border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition-all duration-300 hover:scale-105">
                            Cancel
                        </Button>
                    </Link>
                    <Button type="submit" :disabled="form.processing" 
                        class="px-8 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed">
                        <Save class="h-4 w-4 mr-2" />
                        {{ form.processing ? 'Creating...' : 'Create Order' }}
                    </Button>
                </div>
            </form>
        </div>

        <!-- Price List Dialog -->
        <Dialog v-model:open="showPriceListDialog">
            <DialogContent class="sm:max-w-[800px] max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle class="flex items-center space-x-2">
                        <DollarSign class="h-5 w-5 text-blue-600" />
                        <span>Price Lists - {{ selectedVendorForPriceList?.company }}</span>
                    </DialogTitle>
                    <DialogDescription>
                        View all price lists for this vendor
                    </DialogDescription>
                </DialogHeader>
                
                <div v-if="isLoadingPriceLists" class="flex items-center justify-center py-12">
                    <div class="text-center">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto mb-2"></div>
                        <p class="text-sm text-gray-600">Loading price lists...</p>
                    </div>
                </div>

                <div v-else-if="vendorPriceLists.length === 0" class="text-center py-12">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <DollarSign class="h-8 w-8 text-gray-400" />
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">No Price Lists</h3>
                    <p class="text-sm text-gray-600">This vendor doesn't have any price lists yet.</p>
                </div>

                <div v-else class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-blue-50 to-indigo-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <MapPin class="h-4 w-4 text-gray-500" />
                                            <span>Origin</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <MapPin class="h-4 w-4 text-gray-500" />
                                            <span>Destination</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <DollarSign class="h-4 w-4 text-gray-500" />
                                            <span>Price per KG</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <DollarSign class="h-4 w-4 text-gray-500" />
                                            <span>Price per Unit</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <Package class="h-4 w-4 text-gray-500" />
                                            <span>Unit Type</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <Package class="h-4 w-4 text-gray-500" />
                                            <span>Min Weight</span>
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr 
                                    v-for="priceList in vendorPriceLists" 
                                    :key="priceList.id"
                                    class="hover:bg-blue-50/50 transition-colors duration-150"
                                >
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                                <MapPin class="h-4 w-4 text-green-600" />
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ priceList.origin }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                <MapPin class="h-4 w-4 text-blue-600" />
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ priceList.destination }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-2 h-2 bg-green-500 rounded-full mr-2"></div>
                                            <span class="text-sm font-semibold text-green-700">{{ priceList.formatted_price_per_kg }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-2 h-2 bg-blue-500 rounded-full mr-2"></div>
                                            <span class="text-sm font-semibold text-blue-700">{{ priceList.formatted_price_per_unit }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <Badge variant="secondary" class="bg-indigo-100 text-indigo-800 border-indigo-200">
                                            {{ priceList.unit_type }}
                                        </Badge>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-gray-700 font-medium">{{ priceList.min_weight_kg }} kg</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="closePriceListDialog">
                        Close
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

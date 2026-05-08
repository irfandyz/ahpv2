<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { debounce } from 'lodash-es';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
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
    FileText,
    AlertCircle,
    CheckCircle,
    Search,
    Filter,
    Plus
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface OrderCostDetail {
    id: number;
    name: string;
    amount: number;
    description?: string;
}

interface Vendor {
    id: number;
    company: string;
}

interface OrderCost {
    id: number;
    vendor: {
        id: number;
        company: string;
    };
    order: {
        id: number;
        order_number: string;
        origin: string;
        destination: string;
        customer: {
            name: string;
        };
    };
    moda: string;
    type_unit: string;
    description: string;
    total_cost: number;
    order_cost_details: OrderCostDetail[];
}

interface Props {
    orderCosts: OrderCost[];
    vendors: Vendor[];
    filters: {
        vendor_id: string;
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Vendor Order Credits', href: '/vendor-order-credits' },
    { title: 'Create', href: '#' },
];

const selectedOrderCostIds = ref<number[]>([]);
const mode = ref<'single' | 'multiple'>('single'); // 'single' or 'multiple'
const searchQuery = ref(props.filters.search);
const selectedVendorId = ref(props.filters.vendor_id || '');

const form = useForm({
    order_cost_ids: [] as number[],
});

// Dialog for single mode confirmation
const showConfirmDialog = ref(false);
const orderCostToCreate = ref<OrderCost | null>(null);


// Apply filters
const applyFilters = () => {
    router.get(route('vendor-order-credits.create'), {
        vendor_id: selectedVendorId.value,
        search: searchQuery.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Debounce search function
const debouncedApplyFilters = debounce(() => {
    applyFilters();
}, 300);

watch(searchQuery, () => {
    debouncedApplyFilters();
});

watch(selectedVendorId, () => {
    applyFilters();
});

const selectedOrderCosts = computed(() => {
    return props.orderCosts.filter(oc => selectedOrderCostIds.value.includes(oc.id));
});

// Filter order costs based on selected vendor (for multiple mode)
const filteredOrderCosts = computed(() => {
    // If no selection or single mode, show all order costs
    if (selectedOrderCostIds.value.length === 0 || mode.value === 'single') {
        return props.orderCosts;
    }
    
    // Get the first selected order cost to get the vendor
    const firstSelected = props.orderCosts.find(oc => 
        selectedOrderCostIds.value.includes(oc.id)
    );
    
    if (!firstSelected || !firstSelected.vendor) {
        return props.orderCosts;
    }
    
    const selectedVendorId = firstSelected.vendor.id;
    
    // Only show order costs with the same vendor
    return props.orderCosts.filter(oc => oc.vendor?.id === selectedVendorId);
});

const moneyInt = (value: unknown): number => {
    if (value === null || value === undefined || value === '') return 0;
    if (typeof value === 'number') return Number.isFinite(value) ? Math.round(value) : 0;
    const n = Number(String(value).replace(/\s/g, ''));
    return Number.isFinite(n) ? Math.round(n) : 0;
};

const totalCost = computed(() => {
    return selectedOrderCosts.value.reduce((sum, oc) => sum + moneyInt(oc.total_cost), 0);
});

const toggleOrderCost = (orderCostId: number) => {
    const index = selectedOrderCostIds.value.indexOf(orderCostId);
    if (index > -1) {
        selectedOrderCostIds.value.splice(index, 1);
    } else {
        // Validate: jika sudah ada selected, cek vendor yang sama
        if (selectedOrderCostIds.value.length > 0) {
            const firstSelected = props.orderCosts.find(oc => 
                selectedOrderCostIds.value.includes(oc.id)
            );
            const newSelected = props.orderCosts.find(oc => oc.id === orderCostId);
            
            if (firstSelected?.vendor?.id !== newSelected?.vendor?.id) {
                alert('Semua order cost harus memiliki vendor yang sama.');
                return;
            }
        }
        selectedOrderCostIds.value.push(orderCostId);
    }
};

const openConfirmDialog = (orderCost: OrderCost) => {
    orderCostToCreate.value = orderCost;
    showConfirmDialog.value = true;
};

const closeConfirmDialog = () => {
    showConfirmDialog.value = false;
    orderCostToCreate.value = null;
};

const isSubmitting = ref(false);

const createSingle = () => {
    if (!orderCostToCreate.value || isSubmitting.value) return;

    isSubmitting.value = true;
    const singleForm = useForm({
        order_cost_ids: [orderCostToCreate.value.id],
    });

    singleForm.post(route('vendor-order-credits.store'), {
        onSuccess: () => {
            closeConfirmDialog();
            isSubmitting.value = false;
        },
        onError: () => {
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};

const submitMultiple = () => {
    if (form.processing || isSubmitting.value) return;
    
    if (selectedOrderCostIds.value.length === 0) {
        alert('Pilih minimal satu order cost.');
        return;
    }

    if (selectedOrderCostIds.value.length < 2) {
        alert('Untuk mode multiple, pilih minimal 2 order cost.');
        return;
    }

    isSubmitting.value = true;
    form.order_cost_ids = selectedOrderCostIds.value;
    form.post(route('vendor-order-credits.store'), {
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};
</script>

<template>
    <Head title="Create Vendor Order Credit" />
    <AppLayout :breadcrumbs="breadcrumbs">

        <div class="space-y-8 p-6">
            <!-- Header with Mode Switch -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Button variant="ghost" size="icon" @click="router.visit(route('vendor-order-credits.index'))">
                        <ArrowLeft class="h-5 w-5" />
                    </Button>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Create Vendor Order Credit</h1>
                        <p class="text-sm text-gray-600 mt-1">Select order costs to create a VOC</p>
                    </div>
                </div>

                <!-- Mode Toggle -->
                <div class="flex items-center gap-3">
                            <Label class="text-sm font-medium">Mode:</Label>
                    <div class="flex gap-2">
                        <Button
                            :variant="mode === 'single' ? 'default' : 'outline'"
                            :class="mode === 'single' ? 'bg-blue-600 text-white' : ''"
                            @click="mode = 'single'"
                            size="sm"
                        >
                            Single
                        </Button>
                        <Button
                            :variant="mode === 'multiple' ? 'default' : 'outline'"
                            :class="mode === 'multiple' ? 'bg-blue-600 text-white' : ''"
                            @click="mode = 'multiple'"
                            size="sm"
                        >
                            Multiple
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Filter class="h-5 w-5" />
                        Filter
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Vendor Filter -->
                        <div>
                            <Label for="vendor">Vendor</Label>
                            <select 
                                id="vendor"
                                v-model="selectedVendorId"
                                class="mt-1 flex h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm ring-offset-background placeholder:text-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">All Vendors</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id.toString()">
                                    {{ vendor.company }}
                                </option>
                            </select>
                        </div>

                        <!-- Search -->
                        <div>
                            <Label for="search">Search Order Number</Label>
                            <div class="relative mt-1">
                                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                                <Input
                                    id="search"
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Enter order number..."
                                    class="pl-10"
                                />
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="space-y-6">
                    <!-- Order Costs List -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <div>
                                    <CardTitle>Available Order Costs</CardTitle>
                                    <CardDescription>
                                        {{ mode === 'single' ? 'Click Create to make a VOC per item' : 'Select order costs with the checkbox to create a single VOC' }}
                                    </CardDescription>
                                </div>
                                <!-- Create Button for Multiple Mode -->
                                <div v-if="mode === 'multiple'">
                                    <Button
                                        @click="submitMultiple"
                                        :disabled="selectedOrderCostIds.length < 2 || form.processing || isSubmitting"
                                        class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <CheckCircle v-if="!form.processing && !isSubmitting" class="mr-2 h-4 w-4" />
                                        <svg v-else class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        {{ form.processing || isSubmitting ? 'Creating...' : 'Create VOC' }}
                                        <span v-if="selectedOrderCostIds.length > 0 && !form.processing && !isSubmitting" class="ml-2">
                                            ({{ selectedOrderCostIds.length }} items - {{ formatCurrency(totalCost) }})
                                        </span>
                                    </Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div v-if="orderCosts.length === 0" 
                                class="text-center py-12 text-gray-500">
                                <AlertCircle class="mx-auto h-12 w-12 text-gray-400 mb-4" />
                                <p>No order costs available</p>
                            </div>

                            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div v-for="orderCost in filteredOrderCosts" :key="orderCost.id"
                                    :class="[
                                        'border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition-colors',
                                        mode === 'multiple' && selectedOrderCostIds.includes(orderCost.id) ? 'border-blue-500 bg-blue-50' : '',
                                        mode === 'multiple' ? 'cursor-pointer' : ''
                                    ]"
                                    @click="mode === 'multiple' && toggleOrderCost(orderCost.id)">
                                    <div class="flex items-start gap-4">
                                        <!-- Checkbox for Multiple Mode -->
                                        <Checkbox 
                                            v-if="mode === 'multiple'"
                                            :checked="selectedOrderCostIds.includes(orderCost.id)"
                                            @update:checked="() => toggleOrderCost(orderCost.id)"
                                            class="mt-1"
                                        />
                                        
                                        <div class="flex-1">
                                            <div class="flex items-start justify-between mb-2">
                                                <div>
                                                    <p class="font-semibold text-gray-900">{{ orderCost.order?.order_number || '-' }}</p>
                                                    <p class="text-sm text-gray-600">{{ orderCost.order?.customer?.name || '-' }}</p>
                                                    <p class="text-sm text-gray-600">{{ orderCost.order?.origin + ' -> ' + orderCost.order?.destination || '-' }}</p>
                                                </div>
                                                <Badge class="bg-blue-100 text-blue-800">
                                                    {{ formatCurrency(orderCost.total_cost || 0) }}
                                                </Badge>
                                            </div>
                                            
                                            <div class="grid grid-cols-2 gap-4 text-sm">
                                                <div>
                                                    <p class="text-gray-600">Vendor:</p>
                                                    <p class="font-medium text-gray-900">{{ orderCost.vendor?.company || '-' }}</p>
                                                </div>
                                                <div>
                                                    <p class="text-gray-600">Moda:</p>
                                                    <p class="font-medium text-gray-900">{{ orderCost.moda || '-' }}</p>
                                                </div>
                                                <div v-if="orderCost.type_unit">
                                                    <p class="text-gray-600">Type Unit:</p>
                                                    <p class="font-medium text-gray-900">{{ orderCost.type_unit }}</p>
                                                </div>
                                            </div>

                                            <div v-if="orderCost.order_cost_details && orderCost.order_cost_details.length > 0" class="mt-3">
                                                <p class="text-sm font-medium text-gray-700 mb-2">Cost Details:</p>
                                                <div class="space-y-1">
                                                    <div v-for="detail in orderCost.order_cost_details" :key="detail.id"
                                                        class="flex justify-between text-sm">
                                                        <span class="text-gray-600">{{ detail.name }}</span>
                                                        <span class="font-medium text-gray-900">{{ formatCurrency(detail.amount || 0) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Create Button for Single Mode -->
                                    <div v-if="mode === 'single'" class="mt-4">
                                        <Button 
                                            @click="openConfirmDialog(orderCost)"
                                            :disabled="isSubmitting"
                                            class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                        >
                                            <Plus class="mr-2 h-4 w-4" />
                                            Create
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
            </div>
        </div>

        <!-- Confirmation Dialog for Single Mode -->
        <Dialog :open="showConfirmDialog" @update:open="showConfirmDialog = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Confirm Create VOC</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to create a Vendor Order Credit for this order cost?
                    </DialogDescription>
                </DialogHeader>

                <div v-if="orderCostToCreate" class="py-4">
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm text-gray-600">Order Number:</p>
                            <p class="font-semibold text-gray-900">{{ orderCostToCreate.order?.order_number }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Vendor:</p>
                            <p class="font-semibold text-gray-900">{{ orderCostToCreate.vendor?.company }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Total Cost:</p>
                            <p class="font-semibold text-blue-600">{{ formatCurrency(orderCostToCreate.total_cost || 0) }}</p>
                        </div>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="closeConfirmDialog" :disabled="isSubmitting">
                        Cancel
                    </Button>
                    <Button @click="createSingle" :disabled="isSubmitting" class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg v-if="isSubmitting" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ isSubmitting ? 'Creating...' : 'Yes, Create VOC' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
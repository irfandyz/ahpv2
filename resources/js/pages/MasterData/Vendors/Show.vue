<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { 
    ArrowLeft, 
    Edit, 
    Trash2, 
    Building2, 
    MapPin, 
    Phone, 
    User, 
    Car, 
    Globe, 
    Calendar,
    Truck,
    Ship,
    Train,
    Plane,
    Package,
    DollarSign,
    Eye,
    Plus,
    Search,
    X,
    Upload,
    Download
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

interface Vendor {
        id: number;
    company: string;
    type: string;
    address: string;
    city: string;
    pic: string;
    title_pic: string;
    phone: string;
    moda: string[];
    fleet: string;
    area_service_coverage: string;
    due_date: number;
    order_costs: OrderCost[];
    order_costs_count: number;
    price_lists: PriceListVendor[];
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
    vendor: Vendor;
    analytics: Analytics;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Vendors', href: '/vendors' },
    { title: props.vendor.company, href: '#' },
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

// Dialog state
const showAddDialog = ref(false);
const showEditDialog = ref(false);
const showDeleteDialog = ref(false);
const showImportDialog = ref(false);
const selectedPriceList = ref<PriceListVendor | null>(null);

// Import preview state
const previewData = ref<any[]>([]);
const importErrors = ref<string[]>([]);
const isValidatingFile = ref(false);

// Search state
const searchQuery = ref('');

// Computed properties
const filteredPriceLists = computed(() => {
    if (!props.vendor.price_lists) return [];
    
    if (!searchQuery.value.trim()) {
        return props.vendor.price_lists;
    }
    
    const query = searchQuery.value.toLowerCase().trim();
    return props.vendor.price_lists.filter((priceList: PriceListVendor) => 
        priceList.origin.toLowerCase().includes(query) ||
        priceList.destination.toLowerCase().includes(query) ||
        priceList.unit_type.toLowerCase().includes(query) ||
        (priceList.description && priceList.description.toLowerCase().includes(query))
    );
});

// Search functions
const clearSearch = () => {
    searchQuery.value = '';
};

// Forms
const addForm = useForm({
    origin: '',
    destination: '',
    price_per_kg: '0',
    price_per_unit: '0',
    unit_type: '',
    min_weight_kg: '0',
    description: '',
});

const editForm = useForm({
    origin: '',
    destination: '',
    price_per_kg: '0',
    price_per_unit: '0',
    unit_type: '',
    min_weight_kg: '0',
    description: '',
});

const deleteForm = useForm({});

const importForm = useForm({
    file: null as File | null,
});

// Dialog functions
const openAddDialog = () => {
    // Close any other open dialogs first
    showImportDialog.value = false;
    showEditDialog.value = false;
    showDeleteDialog.value = false;
    
    addForm.reset();
    showAddDialog.value = true;
};

const closeAddDialog = () => {
    showAddDialog.value = false;
    addForm.reset();
};

const openEditDialog = (priceList: PriceListVendor) => {
    // Close any other open dialogs first
    showAddDialog.value = false;
    showImportDialog.value = false;
    showDeleteDialog.value = false;
    
    selectedPriceList.value = priceList;
    editForm.origin = priceList.origin;
    editForm.destination = priceList.destination;
    editForm.price_per_kg = priceList.price_per_kg.toString();
    editForm.price_per_unit = priceList.price_per_unit.toString();
    editForm.unit_type = priceList.unit_type;
    editForm.min_weight_kg = priceList.min_weight_kg.toString();
    editForm.description = priceList.description || '';
    showEditDialog.value = true;
};

const closeEditDialog = () => {
    showEditDialog.value = false;
    selectedPriceList.value = null;
    editForm.reset();
};

const openDeleteDialog = (priceList: PriceListVendor) => {
    // Close any other open dialogs first
    showAddDialog.value = false;
    showEditDialog.value = false;
    showImportDialog.value = false;
    
    selectedPriceList.value = priceList;
    showDeleteDialog.value = true;
};

const closeDeleteDialog = () => {
    showDeleteDialog.value = false;
    selectedPriceList.value = null;
};

const openImportDialog = () => {
    // Close any other open dialogs first
    showAddDialog.value = false;
    showEditDialog.value = false;
    showDeleteDialog.value = false;
    
    // Reset all form data
    previewData.value = [];
    importErrors.value = [];
    importForm.file = null;
    isValidatingFile.value = false;
    
    // Set dialog to open
    showImportDialog.value = true;
};

const closeImportDialog = () => {
    showImportDialog.value = false;
    previewData.value = [];
    importErrors.value = [];
    importForm.file = null;
    isValidatingFile.value = false;
};

// Form submissions
const submitAddForm = () => {
    addForm.post(route('api.vendors.price-lists.store', props.vendor.id), {
        onSuccess: () => {
            closeAddDialog();
        },
    });
};

const submitEditForm = () => {
    if (!selectedPriceList.value) return;
    
    editForm.put(route('api.price-list-vendors.update', selectedPriceList.value.id), {
        onSuccess: () => {
            closeEditDialog();
        },
    });
};

const confirmDelete = () => {
    if (!selectedPriceList.value) return;
    
    deleteForm.delete(route('api.price-list-vendors.destroy', selectedPriceList.value.id), {
        onSuccess: () => {
            closeDeleteDialog();
        },
    });
};

const handleFileChange = async (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        importForm.file = target.files[0];
        isValidatingFile.value = true;
        previewData.value = [];
        importErrors.value = [];
        
        try {
            const formData = new FormData();
            formData.append('file', importForm.file);
            
            const response = await fetch(route('api.vendors.price-lists.preview-import', props.vendor.id), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Accept': 'application/json',
                },
                body: formData,
            });
            
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                throw new Error('Failed to parse server response');
            }
            
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to read file');
            }
            
            console.log('Import preview result:', result);
            
            previewData.value = result.data || [];
            importErrors.value = result.errors || [];
            
            if (previewData.value.length === 0) {
                // No valid rows found
                let errorMsg = 'No valid data rows found. ';
                if (importErrors.value.length > 0) {
                    errorMsg += 'Errors: ' + importErrors.value.join('; ');
                } else if (result.debug) {
                    errorMsg += `Debug: total_rows=${result.debug.total_rows_processed}`;
                }
                importErrors.value = [errorMsg];
            }
        } catch (error) {
            importErrors.value = [error instanceof Error ? error.message : 'Failed to validate file'];
            console.error('Preview error:', error);
        } finally {
            isValidatingFile.value = false;
        }
    }
};

const downloadTemplate = () => {
    // Create CSV template with UTF-8 BOM for Excel compatibility
    const headers = 'origin,destination,price_per_kg,price_per_unit,unit_type,min_weight_kg,description\n';
    const example1 = 'Jakarta,Bandung,5000,10000,Unit,100,Regular shipping\n';
    const example2 = 'Surabaya,Yogyakarta,6000,12000,Unit,150,Express shipping';
    
    const csv = headers + example1 + example2;
    
    // Add BOM for proper Excel encoding
    const blobWithBOM = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    
    const link = document.createElement('a');
    const url = URL.createObjectURL(blobWithBOM);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'price_list_template.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

const submitImportForm = () => {
    if (!importForm.file || previewData.value.length === 0) {
        return;
    }
    
    // Submit using Inertia router with data as separate property
    importForm.transform((data) => ({
        ...data,
        import_data: previewData.value,
    })).post(route('api.vendors.price-lists.import', props.vendor.id), {
        onSuccess: () => {
            closeImportDialog();
        },
        onError: (errors) => {
            console.error('Import errors:', errors);
        },
    });
};
</script>

<template>
        <Head :title="`${props.vendor.company} - Vendor Details`" />
        
        <!-- Flash Messages -->
        <div v-if="($page.props.flash as any)?.success" class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
            {{ ($page.props.flash as any)?.success }}
        </div>

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                <div class="flex items-center space-x-4">
                        <div class="flex-shrink-0">
                            <div class="relative">
                                <div class="h-12 w-12 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                                    <Building2 class="h-6 w-6 text-white" />
                                </div>
                            </div>
                        </div>
                        <div class="text-white">
                            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ vendor.company }}</h1>
                            <p class="mt-1 text-sm text-blue-200">Vendor details and information</p>
                    </div>
                </div>
                    <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
                        <Link :href="route('vendors.index')" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300">
                            <ArrowLeft class="mr-2 h-4 w-4" />
                            Back to Vendors
                        </Link>
                        <Link :href="route('vendors.edit', vendor.id)" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300">
                            <Edit class="mr-2 h-4 w-4" />
                            Edit Vendor
                    </Link>
                </div>
            </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6">
            <div class="space-y-6">

            <!-- Vendor Information -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl overflow-hidden">
                    <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                            <Building2 class="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <span class="text-lg font-semibold text-gray-900">{{ vendor.company }}</span>
                            <Badge variant="secondary" class="ml-3 bg-blue-100 text-blue-800 border-blue-200">{{ vendor.type.toUpperCase() }}</Badge>
                        </div>
                        </CardTitle>
                    <CardDescription class="text-gray-600">
                        Vendor details and contact information
                    </CardDescription>
                    </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                                    <MapPin class="h-4 w-4 text-blue-600" />
                        </div>
                                <div>
                                    <p class="font-medium">{{ vendor.address }}</p>
                                    <p class="text-sm text-gray-600">{{ vendor.city }}</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center">
                                    <Phone class="h-4 w-4 text-green-600" />
                                </div>
                                <p>{{ vendor.phone }}</p>
                            </div>
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center">
                                    <User class="h-4 w-4 text-purple-600" />
                        </div>
                            <div>
                                    <p class="font-medium">{{ vendor.pic }}</p>
                                <p class="text-sm text-gray-600">{{ vendor.title_pic }}</p>
                            </div>
                                </div>
                            </div>
                        <div class="space-y-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-red-100 rounded-lg flex items-center justify-center">
                                    <Car class="h-4 w-4 text-orange-600" />
                        </div>
                                <div>
                                    <p class="font-medium">Fleet Type</p>
                                    <p class="text-sm text-gray-600">{{ vendor.fleet }}</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-lg flex items-center justify-center">
                                    <Globe class="h-4 w-4 text-indigo-600" />
                            </div>
                                <div>
                                    <p class="font-medium">Service Coverage</p>
                                    <p class="text-sm text-gray-600">{{ vendor.area_service_coverage }}</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-teal-100 to-cyan-100 rounded-lg flex items-center justify-center">
                                    <Calendar class="h-4 w-4 text-teal-600" />
                                </div>
                                <div>
                                    <p class="font-medium">Payment Terms</p>
                                    <p class="text-sm text-gray-600 ml-6">{{ vendor.due_date }} days</p>
                                </div>
                            </div>
                        </div>
            </div>

                    <Separator class="my-6" />
                    
                            <div>
                        <h4 class="font-medium mb-3">Transportation Modes</h4>
                        <div class="flex flex-wrap gap-2">
                            <Badge 
                                v-for="moda in vendor.moda" 
                                :key="moda" 
                                variant="secondary"
                                class="flex items-center space-x-1"
                            >
                                <component :is="getModaIcon(moda)" class="h-3 w-3" />
                                <span>{{ moda.toUpperCase() }}</span>
                            </Badge>
                            </div>
                        </div>
                    </CardContent>
                </Card>

            <!-- Price Lists -->
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl overflow-hidden">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                                <DollarSign class="h-5 w-5 text-blue-600" />
                            </div>
                            <div>
                                <span class="text-lg font-semibold text-gray-900">Price Lists</span>
                                <Badge variant="secondary" class="ml-3 bg-blue-100 text-blue-800 border-blue-200">{{ props.vendor.price_lists?.length || 0 }}</Badge>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <Button @click="openImportDialog" size="sm" variant="outline" class="border-green-300 hover:bg-green-50 text-green-700 transition-all duration-300" type="button">
                                <Upload class="h-4 w-4 mr-2" />
                                Import Excel
                            </Button>
                            <Button @click="openAddDialog" size="sm" class="bg-blue-600 hover:bg-blue-700 text-white transition-all duration-300" type="button">
                                <Plus class="h-4 w-4 mr-2" />
                                Add Price List
                            </Button>
                        </div>
                        </CardTitle>
                    <CardDescription class="text-gray-600">
                        Manage pricing information for different routes and services
                        </CardDescription>
                    </CardHeader>
                <CardContent class="p-4">
                    <!-- Search Section -->
                    <div v-if="props.vendor.price_lists && props.vendor.price_lists.length > 0" class="mb-4">
                        <div class="flex items-center space-x-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <Search class="h-4 w-4 text-gray-400" />
                                </div>
                                <Input
                                    v-model="searchQuery"
                                    placeholder="Search price lists by origin, destination, unit type, or description..."
                                    class="pl-10 pr-10"
                                />
                            </div>
                            <Button
                                v-if="searchQuery"
                                variant="outline"
                                size="sm"
                                @click="clearSearch"
                                class="shrink-0"
                            >
                                <X class="h-4 w-4" />
                            </Button>
                        </div>
                        <div v-if="searchQuery" class="mt-2 text-sm text-gray-600">
                            Showing {{ filteredPriceLists.length }} of {{ props.vendor.price_lists.length }} price lists
                        </div>
                    </div>

                    <div v-if="filteredPriceLists && filteredPriceLists.length > 0" class="overflow-hidden rounded-lg border border-gray-200 bg-white">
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
                                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                            Description
                                        </th>
                                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr 
                                        v-for="priceList in filteredPriceLists" 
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
                                        <td class="px-6 py-4">
                                            <p class="text-sm text-gray-600 max-w-xs truncate" :title="priceList.description || '-'">
                                                {{ priceList.description || '-' }}
                                            </p>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex items-center justify-end space-x-2">
                                                <Button 
                                                    @click="openEditDialog(priceList)" 
                                                    variant="outline" 
                                                    size="sm"
                                                    class="h-8 w-8 p-0 hover:bg-blue-50 hover:border-blue-300"
                                                >
                                                    <Edit class="h-4 w-4 text-blue-600" />
                                                </Button>
                                                <Button 
                                                    @click="openDeleteDialog(priceList)" 
                                                    variant="outline" 
                                                    size="sm"
                                                    class="h-8 w-8 p-0 text-red-600 hover:text-red-700 hover:bg-red-50 hover:border-red-300"
                                                >
                                                    <Trash2 class="h-4 w-4" />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- No search results -->
                    <div v-else-if="searchQuery && filteredPriceLists.length === 0" class="text-center py-8">
                        <div class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <Search class="h-5 w-5 text-gray-400" />
                        </div>
                        <h3 class="text-sm font-semibold text-gray-900 mb-1">No Results Found</h3>
                        <p class="text-xs text-gray-500 mb-4">No price lists match your search criteria.</p>
                        <Button @click="clearSearch" variant="outline" size="sm">
                            <X class="h-4 w-4 mr-1" />
                            Clear Search
                        </Button>
                    </div>
                    
                    <!-- No price lists -->
                    <div v-else-if="!props.vendor.price_lists || props.vendor.price_lists.length === 0" class="text-center py-6">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <DollarSign class="h-5 w-5 text-blue-600" />
                        </div>
                        <h3 class="text-sm font-semibold text-gray-900 mb-1">No Price Lists Yet</h3>
                        <p class="text-xs text-gray-500 mb-4">This vendor doesn't have any price lists yet. Add one to get started.</p>
                        <Button @click="openAddDialog" size="sm" class="bg-blue-600 hover:bg-blue-700">
                            <Plus class="h-4 w-4 mr-1" />
                            Add Price List
                        </Button>
                        </div>
                    </CardContent>
                </Card>

            <!-- Analytics -->
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl overflow-hidden">
                    <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                            <Package class="h-5 w-5 text-blue-600" />
                        </div>
                            <div>
                            <span class="text-lg font-semibold text-gray-900">Analytics</span>
                            <Badge variant="secondary" class="ml-3 bg-blue-100 text-blue-800 border-blue-200">{{ vendor.order_costs_count }}</Badge>
                        </div>
                        </CardTitle>
                        <CardDescription class="text-gray-600">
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
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl overflow-hidden">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                            <Package class="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <span class="text-lg font-semibold text-gray-900">Order Costs History</span>
                            <Badge variant="secondary" class="ml-3 bg-blue-100 text-blue-800 border-blue-200">{{ vendor.order_costs?.length || 0 }}</Badge>
            </div>
                    </CardTitle>
                    <CardDescription class="text-gray-600">
                        Complete history of order costs associated with this vendor
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div v-if="vendor.order_costs && vendor.order_costs.length > 0" class="space-y-4">
                        <div 
                            v-for="orderCost in vendor.order_costs" 
                            :key="orderCost.id"
                            class="group relative bg-white/60 backdrop-blur-sm border border-blue-100/50 rounded-xl p-6 hover:shadow-lg hover:shadow-blue-100/50 transition-all duration-300 hover:-translate-y-1"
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
                                <div class="text-right">
                                    <p class="font-semibold text-lg">{{ formatCurrency(getTotalCost(orderCost)) }}</p>
                                    <p class="text-sm text-gray-600">{{ orderCost.order.customer.name }}</p>
                                        </div>
                                        </div>
                            <div class="mt-3 text-sm text-gray-600">
                                <p><strong>Type:</strong> {{ orderCost.type.toUpperCase() }}</p>
                                <p><strong>Moda:</strong> {{ orderCost.moda.toUpperCase() }}</p>
                                <p><strong>Total Cost:</strong> <span class="font-semibold text-red-600">{{ formatCurrency(getTotalCost(orderCost)) }}</span></p>
                                <p v-if="orderCost.description"><strong>Description:</strong> {{ orderCost.description }}</p>
                                        </div>
                                    </div>
                                </div>
                    <div v-else class="text-center py-12">
                        <div class="w-20 h-20 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <Package class="h-10 w-10 text-blue-600" />
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No Order Costs Yet</h3>
                        <p class="text-gray-500">This vendor hasn't been associated with any order costs yet.</p>
                            </div>
                    </CardContent>
                </Card>
                            </div>
                        </div>
                        
        <!-- Dialog Forms -->
        <!-- Add Price List Dialog -->
        <Dialog v-model:open="showAddDialog">
            <DialogContent class="sm:max-w-[600px]">
                <DialogHeader>
                    <DialogTitle>Add Price List</DialogTitle>
                    <DialogDescription>
                        Add a new price list for {{ vendor.company }}
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="submitAddForm" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label for="add-origin">Origin</Label>
                            <Input
                                id="add-origin"
                                v-model="addForm.origin"
                                placeholder="Enter origin"
                                :class="{ 'border-red-500': addForm.errors.origin }"
                            />
                            <p v-if="addForm.errors.origin" class="text-red-500 text-sm mt-1">{{ addForm.errors.origin }}</p>
                                </div>
                                <div>
                            <Label for="add-destination">Destination</Label>
                            <Input
                                id="add-destination"
                                v-model="addForm.destination"
                                placeholder="Enter destination"
                                :class="{ 'border-red-500': addForm.errors.destination }"
                            />
                            <p v-if="addForm.errors.destination" class="text-red-500 text-sm mt-1">{{ addForm.errors.destination }}</p>
                                        </div>
                                        </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label for="add-price-per-kg">Price per KG</Label>
                            <Input
                                id="add-price-per-kg"
                                v-model="addForm.price_per_kg"
                                type="number"
                                min="0"
                                placeholder="0"
                                :class="{ 'border-red-500': addForm.errors.price_per_kg }"
                            />
                            <p v-if="addForm.errors.price_per_kg" class="text-red-500 text-sm mt-1">{{ addForm.errors.price_per_kg }}</p>
                                        </div>
                        <div>
                            <Label for="add-price-per-unit">Price per Unit</Label>
                            <Input
                                id="add-price-per-unit"
                                v-model="addForm.price_per_unit"
                                type="number"
                                min="0"
                                placeholder="0"
                                :class="{ 'border-red-500': addForm.errors.price_per_unit }"
                            />
                            <p v-if="addForm.errors.price_per_unit" class="text-red-500 text-sm mt-1">{{ addForm.errors.price_per_unit }}</p>
                                    </div>
                                </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label for="add-unit-type">Unit Type</Label>
                            <Input
                                id="add-unit-type"
                                v-model="addForm.unit_type"
                                placeholder="e.g., kg, ton, 20ft, 40ft"
                                :class="{ 'border-red-500': addForm.errors.unit_type }"
                            />
                            <p v-if="addForm.errors.unit_type" class="text-red-500 text-sm mt-1">{{ addForm.errors.unit_type }}</p>
                            </div>
                        <div>
                            <Label for="add-min-weight">Min Weight (KG)</Label>
                            <Input
                                id="add-min-weight"
                                v-model="addForm.min_weight_kg"
                                type="number"
                                min="0"
                                placeholder="0"
                                :class="{ 'border-red-500': addForm.errors.min_weight_kg }"
                            />
                            <p v-if="addForm.errors.min_weight_kg" class="text-red-500 text-sm mt-1">{{ addForm.errors.min_weight_kg }}</p>
                            </div>
                        </div>
                    <div>
                        <Label for="add-description">Description</Label>
                        <Textarea
                            id="add-description"
                            v-model="addForm.description"
                            placeholder="Enter additional description or notes"
                            :rows="3"
                        />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeAddDialog">Cancel</Button>
                        <Button type="submit" :disabled="addForm.processing">
                            <span v-if="addForm.processing">Adding...</span>
                            <span v-else>Add Price List</span>
                            </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Price List Dialog -->
        <Dialog v-model:open="showEditDialog">
            <DialogContent class="sm:max-w-[600px]">
                <DialogHeader>
                    <DialogTitle>Edit Price List</DialogTitle>
                    <DialogDescription>
                        Update price list for {{ vendor.company }}
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="submitEditForm" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label for="edit-origin">Origin</Label>
                            <Input
                                id="edit-origin"
                                v-model="editForm.origin"
                                placeholder="Enter origin"
                                :class="{ 'border-red-500': editForm.errors.origin }"
                            />
                            <p v-if="editForm.errors.origin" class="text-red-500 text-sm mt-1">{{ editForm.errors.origin }}</p>
                        </div>
                        <div>
                            <Label for="edit-destination">Destination</Label>
                            <Input
                                id="edit-destination"
                                v-model="editForm.destination"
                                placeholder="Enter destination"
                                :class="{ 'border-red-500': editForm.errors.destination }"
                            />
                            <p v-if="editForm.errors.destination" class="text-red-500 text-sm mt-1">{{ editForm.errors.destination }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label for="edit-price-per-kg">Price per KG</Label>
                            <Input
                                id="edit-price-per-kg"
                                v-model="editForm.price_per_kg"
                                type="number"
                                min="0"
                                placeholder="0"
                                :class="{ 'border-red-500': editForm.errors.price_per_kg }"
                            />
                            <p v-if="editForm.errors.price_per_kg" class="text-red-500 text-sm mt-1">{{ editForm.errors.price_per_kg }}</p>
                        </div>
                        <div>
                            <Label for="edit-price-per-unit">Price per Unit</Label>
                            <Input
                                id="edit-price-per-unit"
                                v-model="editForm.price_per_unit"
                                type="number"
                                min="0"
                                placeholder="0"
                                :class="{ 'border-red-500': editForm.errors.price_per_unit }"
                            />
                            <p v-if="editForm.errors.price_per_unit" class="text-red-500 text-sm mt-1">{{ editForm.errors.price_per_unit }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label for="edit-unit-type">Unit Type</Label>
                            <Input
                                id="edit-unit-type"
                                v-model="editForm.unit_type"
                                placeholder="e.g., kg, ton, 20ft, 40ft"
                                :class="{ 'border-red-500': editForm.errors.unit_type }"
                            />
                            <p v-if="editForm.errors.unit_type" class="text-red-500 text-sm mt-1">{{ editForm.errors.unit_type }}</p>
                        </div>
                        <div>
                            <Label for="edit-min-weight">Min Weight (KG)</Label>
                            <Input
                                id="edit-min-weight"
                                v-model="editForm.min_weight_kg"
                                type="number"
                                min="0"
                                placeholder="0"
                                :class="{ 'border-red-500': editForm.errors.min_weight_kg }"
                            />
                            <p v-if="editForm.errors.min_weight_kg" class="text-red-500 text-sm mt-1">{{ editForm.errors.min_weight_kg }}</p>
                        </div>
                    </div>
                    <div>
                        <Label for="edit-description">Description</Label>
                        <Textarea
                            id="edit-description"
                            v-model="editForm.description"
                            placeholder="Enter additional description or notes"
                            :rows="3"
                        />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeEditDialog">Cancel</Button>
                        <Button type="submit" :disabled="editForm.processing">
                            <span v-if="editForm.processing">Updating...</span>
                            <span v-else>Update Price List</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="showDeleteDialog">
            <DialogContent class="sm:max-w-[400px]">
                <DialogHeader>
                    <DialogTitle>Delete Price List</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete this price list? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedPriceList" class="py-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="font-medium">{{ selectedPriceList.origin }} → {{ selectedPriceList.destination }}</p>
                        <p class="text-sm text-gray-600">{{ selectedPriceList.formatted_price_per_kg }} / {{ selectedPriceList.formatted_price_per_unit }}</p>
                        <p class="text-sm text-gray-600">{{ selectedPriceList.unit_type }} - Min: {{ selectedPriceList.min_weight_kg }} kg</p>
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="closeDeleteDialog">Cancel</Button>
                    <Button type="button" variant="destructive" @click="confirmDelete" :disabled="deleteForm.processing">
                        <span v-if="deleteForm.processing">Deleting...</span>
                        <span v-else>Delete Price List</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Import Excel Dialog -->
        <Dialog :open="showImportDialog" @update:open="(val) => showImportDialog = val">
            <DialogContent class="sm:max-w-[800px] max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Import Price Lists from Excel</DialogTitle>
                    <DialogDescription>
                        Upload a CSV file (.csv) to import price lists for {{ vendor.company }}
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="submitImportForm" class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <Label for="file">CSV File (.csv)</Label>
                            <Button type="button" variant="outline" size="sm" @click="downloadTemplate" class="text-xs">
                                <Download class="h-3 w-3 mr-1" />
                                Download Template
                            </Button>
                        </div>
                        <Input
                            id="file"
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            @change="handleFileChange"
                            :class="{ 'border-red-500': importForm.errors.file }"
                            :disabled="importForm.processing"
                        />
                        <p v-if="importForm.errors.file" class="text-red-500 text-sm mt-1">{{ importForm.errors.file }}</p>
                        <p class="text-xs text-gray-500 mt-2">
                            Upload a file with header row: origin, destination, price_per_kg, price_per_unit, unit_type, min_weight_kg, description
                            <br>
                            <span class="text-amber-600 font-medium">Note: First row must contain column headers. Download the template to see the correct format.</span>
                        </p>
                        <div v-if="isValidatingFile" class="mt-2 text-sm text-blue-600">
                            Validating file...
                        </div>
                    </div>

                    <!-- Errors -->
                    <div v-if="importErrors.length > 0" class="p-3 bg-red-50 border border-red-200 rounded-lg">
                        <p class="text-sm font-medium text-red-800 mb-1">Errors found:</p>
                        <ul class="text-xs text-red-700 list-disc list-inside">
                            <li v-for="(error, index) in importErrors" :key="index">{{ error }}</li>
                        </ul>
                    </div>

                    <!-- Preview Data -->
                    <div v-if="previewData.length > 0" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label class="text-sm font-semibold text-gray-700">Preview ({{ previewData.length }} rows will be imported)</Label>
                            <Badge variant="secondary" class="bg-green-100 text-green-800 border-green-200">
                                Valid Data
                            </Badge>
                        </div>
                        <div class="border border-gray-200 rounded-lg overflow-x-auto max-h-60">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">No</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Origin</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Destination</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Price/KG</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Price/Unit</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Unit Type</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Min Weight</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-600 uppercase">Description</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="(row, index) in previewData" :key="index" class="hover:bg-gray-50">
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ index + 1 }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ row.origin }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ row.destination }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ formatCurrency(row.price_per_kg) }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ formatCurrency(row.price_per_unit) }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ row.unit_type }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ row.min_weight_kg }} kg</td>
                                        <td class="px-3 py-2 text-xs text-gray-900">{{ row.description || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeImportDialog">Cancel</Button>
                        <Button type="submit" :disabled="importForm.processing || previewData.length === 0">
                            <span v-if="importForm.processing">Importing...</span>
                            <span v-else>Import {{ previewData.length > 0 ? previewData.length : '' }} Price Lists</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
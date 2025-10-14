<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Plus, Search, Edit, Trash2, Eye, Building2, Mail, Phone, MapPin, User, FileText, Car, Globe, X } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useRole } from '@/composables/useRole';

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
    expeditions_count: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    vendors: {
        data: Vendor[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    success?: string;
    error?: string;
    filters?: {
        search?: string;
        per_page?: number;
    };
}

const props = defineProps<Props>();

const { canManageMasterData } = useRole();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Vendors',
        href: '/vendors',
    },
];

const searchQuery = ref(props.filters?.search ?? '');
const isDeleteDialogOpen = ref(false);
const vendorToDelete = ref<Vendor | null>(null);
const pageSize = ref<number>(props.filters?.per_page ?? props.vendors.per_page);

const deleteForm = useForm({});

// Server-side filtering is applied via controller; use server data directly
const filteredVendors = computed(() => props.vendors.data);

const openDeleteDialog = (vendor: Vendor) => {
    vendorToDelete.value = vendor;
    isDeleteDialogOpen.value = true;
};

const confirmDelete = () => {
    if (vendorToDelete.value) {
        deleteForm.delete(`/vendors/${vendorToDelete.value.id}`, {
            onSuccess: () => {
                isDeleteDialogOpen.value = false;
                vendorToDelete.value = null;
            },
        });
    }
};

const clearSearch = () => {
    searchQuery.value = '';
};

const getVisiblePages = (): (number | string)[] => {
    const current = props.vendors.current_page;
    const last = props.vendors.last_page;
    const delta = 2;
    
    const range: number[] = [];
    const rangeWithDots: (number | string)[] = [];
    
    for (let i = Math.max(2, current - delta); i <= Math.min(last - 1, current + delta); i++) {
        range.push(i);
    }
    
    if (current - delta > 2) {
        rangeWithDots.push(1, '...');
    } else {
        rangeWithDots.push(1);
    }
    
    rangeWithDots.push(...range);
    
    if (current + delta < last - 1) {
        rangeWithDots.push('...', last);
    } else if (last > 1) {
        rangeWithDots.push(last);
    }
    
    return rangeWithDots;
};

const changePageSize = (newSize: string) => {
    pageSize.value = parseInt(newSize);
    router.get('/vendors', { page: 1, per_page: pageSize.value, search: searchQuery.value }, { preserveState: true, replace: true });
};

// Debounced server-side search
let searchDebounce: ReturnType<typeof setTimeout> | undefined;
watch(searchQuery, (value) => {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        router.get('/vendors', { search: value, per_page: pageSize.value }, { preserveState: true, replace: true });
    }, 300);
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Vendors" />

        <div class="space-y-6 p-5">
            <!-- Header -->
            <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Vendors</h1>
                    <p class="text-muted-foreground">Manage your vendor master data</p>
                </div>
                <Link 
                    v-if="canManageMasterData()"
                    :href="route('vendors.create')" 
                    class="inline-flex items-center px-4 py-2 bg-black text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <Plus class="mr-2 h-4 w-4" />
                    Add Vendor
                </Link>
            </div>

            <!-- Success/Error Messages -->
            <div v-if="props.success" class="bg-green-50 border border-green-200 rounded-lg p-4">
                <p class="text-green-800">{{ props.success }}</p>
            </div>

            <div v-if="props.error" class="bg-red-50 border border-red-200 rounded-lg p-4">
                <p class="text-red-800">{{ props.error }}</p>
            </div>

            <!-- Search and Filters -->
            <Card>
                <CardContent>
                    <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:space-y-0 sm:space-x-4">
                        <div class="flex-1 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <Search class="h-5 w-5 text-gray-400" />
                            </div>
                            <Input
                                v-model="searchQuery"
                                placeholder="Search vendors by company, PIC, city, fleet, services, or moda..."
                                class="pl-10 w-full"
                            />
                        </div>
                        <Button
                            v-if="searchQuery"
                            variant="outline"
                            @click="clearSearch"
                            class="shrink-0"
                        >
                            <X class="mr-2 h-4 w-4" />
                            Clear
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Vendors Table -->
            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Vendors List</CardTitle>
                        <CardDescription>
                            View and manage all vendor information
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left font-medium p-4">Company</th>
                                    <th class="text-left font-medium p-4">Contact Info</th>
                                    <th class="text-left font-medium p-4">Location</th>
                                    <th class="text-left font-medium p-4">Services</th>
                                    <th class="text-left font-medium p-4">Expeditions</th>
                                    <th class="text-left font-medium p-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="vendor in filteredVendors" :key="vendor.id" class="border-b hover:bg-gray-50 transition-colors">
                                    <td class="p-4">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                                    <Building2 class="h-5 w-5 text-blue-600" />
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="font-medium text-gray-900">{{ vendor.company }}</div>
                                                <div class="text-sm text-gray-500">{{ vendor.pic }} - {{ vendor.title_pic }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center text-sm text-gray-600">
                                                <Phone class="h-4 w-4 mr-2 text-gray-400" />
                                                {{ vendor.phone }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center text-sm text-gray-600">
                                                <MapPin class="h-4 w-4 mr-2 text-gray-400" />
                                                {{ vendor.address }}
                                            </div>
                                            <div class="text-sm text-gray-600">{{ vendor.city }}</div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center text-sm text-gray-600">
                                                <Car class="h-4 w-4 mr-2 text-gray-400" />
                                                <div class="flex flex-wrap gap-1">
                                                    <span
                                                        v-for="m in (vendor.moda || '').split(',').map(v => v.trim()).filter(Boolean)"
                                                        :key="m"
                                                        class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700"
                                                    >
                                                        {{ m }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="text-sm text-gray-600">{{ vendor.fleet }}</div>
                                            <div class="text-sm text-gray-600">{{ vendor.area_service_coverage }}</div>
                                        </div>
                                    </td>
                                    <td class="p-4 text-gray-500">
                                        <div class="flex items-center">
                                            <FileText class="h-4 w-4 mr-2 text-gray-400" />
                                            {{ vendor.expeditions_count || 0 }}
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center space-x-2">
                                            <Button variant="outline" size="sm" as-child>
                                                <Link :href="route('vendors.show', vendor.id)">
                                                    <Eye class="h-4 w-4" />
                                                </Link>
                                            </Button>
                                            <Button v-if="canManageMasterData()" variant="outline" size="sm" as-child>
                                                <Link :href="route('vendors.edit', vendor.id)">
                                                    <Edit class="h-4 w-4" />
                                                </Link>
                                            </Button>
                                            <Button 
                                                v-if="canManageMasterData()"
                                                variant="outline" 
                                                size="sm" 
                                                @click="openDeleteDialog(vendor)"
                                                class="text-red-600 hover:text-red-700"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="filteredVendors.length === 0">
                                    <td colspan="6" class="p-8 text-center text-gray-500">
                                        <div class="flex flex-col items-center space-y-2">
                                            <Building2 class="h-12 w-12 text-gray-300" />
                                            <p class="text-lg font-medium">No vendors found</p>
                                            <p class="text-sm">Create your first vendor to get started.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete Vendor</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ vendorToDelete?.company }}"? This action cannot be undone.
                        <span v-if="vendorToDelete?.expeditions_count && vendorToDelete.expeditions_count > 0" class="block mt-2 text-red-600">
                            This vendor has {{ vendorToDelete.expeditions_count }} expeditions and cannot be deleted.
                        </span>
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="isDeleteDialogOpen = false">
                        Cancel
                    </Button>
                    <Button 
                        v-if="!vendorToDelete?.expeditions_count || vendorToDelete.expeditions_count === 0"
                        variant="destructive" 
                        @click="confirmDelete"
                    >
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
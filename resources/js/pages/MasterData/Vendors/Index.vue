<template>
  <Head title="Vendors" />
  <AppLayout :breadcrumbs="breadcrumbItems">
    <!-- Modern Header with Gradient Background -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
      <div class="absolute inset-0 bg-black/20"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
          <div class="flex items-center space-x-5">
            <div class="flex-shrink-0">
              <div class="relative">
                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                  <Building2 class="h-8 w-8 text-white" />
                </div>
              </div>
            </div>
            <div class="text-white">
              <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Vendors</h1>
              <p class="mt-2 text-lg text-blue-200">Manage your vendor master data efficiently</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <Link
              v-if="canManageMasterData()"
              :href="route('vendors.create')"
              class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
            >
              <Plus class="mr-3 h-5 w-5" />
              Add New Vendor
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
      <!-- Success/Error Messages -->
      <div v-if="props.success" class="mb-6 bg-green-50 border-l-4 border-green-400 rounded-lg p-4 shadow-sm">
        <p class="text-green-800 font-medium">{{ props.success }}</p>
      </div>

      <div v-if="props.error" class="mb-6 bg-red-50 border-l-4 border-red-400 rounded-lg p-4 shadow-sm">
        <p class="text-red-800 font-medium">{{ props.error }}</p>
      </div>

      <!-- Search and Filters -->
      <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-blue-100 rounded-lg">
              <Search class="h-5 w-5 text-blue-600" />
            </div>
            <span>Search & Filter</span>
          </CardTitle>
        </CardHeader>
        <CardContent class="p-6">
          <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:space-y-0 sm:space-x-4">
            <div class="flex-1 relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <Search class="h-5 w-5 text-gray-400" />
              </div>
              <Input
                v-model="searchQuery"
                placeholder="Search vendors by company, PIC, city, fleet, services, or moda..."
                class="pl-10 w-full rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
              />
            </div>
            <Button
              v-if="searchQuery"
              variant="outline"
              @click="clearSearch"
              class="shrink-0 rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300"
            >
              <X class="mr-2 h-4 w-4" />
              Clear
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Vendors Stats -->
      <div v-if="filteredVendors.length > 0" class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Building2 class="h-6 w-6 text-blue-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ props.vendors.total }}</div>
              <div class="text-sm text-gray-600">Total Vendors</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <User class="h-6 w-6 text-green-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ ptVendorsCount }}</div>
              <div class="text-sm text-gray-600">PT Companies</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Car class="h-6 w-6 text-purple-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ cvVendorsCount }}</div>
              <div class="text-sm text-gray-600">CV Companies</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-orange-100 to-red-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <FileText class="h-6 w-6 text-orange-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ totalOrdersCount }}</div>
              <div class="text-sm text-gray-600">Total Orders</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <DollarSign class="h-6 w-6 text-amber-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ totalPriceListsCount }}</div>
              <div class="text-sm text-gray-600">Total Price Lists</div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Vendors Grid -->
      <div v-if="filteredVendors.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <Card
          v-for="vendor in filteredVendors"
          :key="vendor.id"
          class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 overflow-hidden group"
        >
          <!-- Vendor Header -->
          <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
            <div class="flex items-start justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                  <Building2 class="h-6 w-6 text-blue-600" />
                </div>
                <div>
                  <CardTitle class="text-lg font-semibold text-gray-900 line-clamp-1">{{ vendor.company }}</CardTitle>
                  <CardDescription class="text-sm text-gray-600 mt-1">
                    {{ vendor.pic }} - {{ vendor.title_pic }}
                  </CardDescription>
                </div>
              </div>
              <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                      :class="vendor.type === 'pt' ? 'bg-green-100 text-green-800' : 'bg-purple-100 text-purple-800'">
                  {{ vendor.type === 'pt' ? 'PT' : 'CV' }}
                </span>
              </div>
            </div>
          </CardHeader>

          <CardContent class="p-6">
            <!-- Contact Information -->
            <div class="space-y-4">
              <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center">
                  <Phone class="h-4 w-4 text-green-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Phone</div>
                  <div class="text-sm text-gray-600">{{ vendor.phone }}</div>
                </div>
              </div>

              <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                  <MapPin class="h-4 w-4 text-blue-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Location</div>
                  <div class="text-sm text-gray-600">{{ vendor.address }}</div>
                  <div class="text-sm text-gray-500">{{ vendor.city }}</div>
                </div>
              </div>

              <!-- Services -->
              <div v-if="vendor.moda" class="space-y-2">
                <div class="flex items-center space-x-3">
                  <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center">
                    <Car class="h-4 w-4 text-purple-600" />
                  </div>
                  <div>
                    <div class="text-sm font-medium text-gray-900">Services</div>
                    <div class="flex flex-wrap gap-1 mt-1">
                      <span
                        v-for="m in (vendor.moda || '').split(',').map(v => v.trim()).filter(Boolean)"
                        :key="m"
                        class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700"
                      >
                        {{ m }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Fleet & Coverage -->
              <div class="space-y-2">
                <div v-if="vendor.fleet" class="text-sm text-gray-600">
                  <span class="font-medium">Fleet:</span> {{ vendor.fleet }}
                </div>
                <div v-if="vendor.area_service_coverage" class="text-sm text-gray-600">
                  <span class="font-medium">Coverage:</span> {{ vendor.area_service_coverage }}
                </div>
              </div>

              <!-- Orders & Price Lists Count -->
              <div class="grid grid-cols-2 gap-4 pt-2 border-t border-gray-100">
                <div class="flex items-center space-x-3">
                  <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-red-100 rounded-lg flex items-center justify-center">
                    <FileText class="h-4 w-4 text-orange-600" />
                  </div>
                  <div>
                    <div class="text-sm font-medium text-gray-900">Orders</div>
                    <div class="text-sm text-gray-600">{{ vendor.order_costs_count || 0 }}</div>
                  </div>
                </div>
                <div class="flex items-center space-x-3">
                  <div class="w-8 h-8 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-lg flex items-center justify-center">
                    <DollarSign class="h-4 w-4 text-amber-600" />
                  </div>
                  <div>
                    <div class="text-sm font-medium text-gray-900">Price Lists</div>
                    <div class="text-sm text-gray-600">{{ vendor.price_lists_count || 0 }}</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100 mt-4">
              <div class="flex space-x-2">
                <Button variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-blue-300/70 hover:bg-blue-50 text-gray-600 hover:text-blue-600 transition-all duration-200">
                  <Link :href="route('vendors.show', vendor.id)">
                    <Eye class="h-4 w-4" />
                  </Link>
                </Button>
                <Button v-if="canManageMasterData()" variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-green-300/70 hover:bg-green-50 text-gray-600 hover:text-green-600 transition-all duration-200">
                  <Link :href="route('vendors.edit', vendor.id)">
                    <Edit class="h-4 w-4" />
                  </Link>
                </Button>
                <Button 
                  v-if="canManageMasterData()"
                  variant="outline" 
                  size="sm" 
                  @click="openDeleteDialog(vendor)"
                  class="rounded-xl border-gray-200 hover:border-red-300/70 hover:bg-red-50 text-gray-600 hover:text-red-600 transition-all duration-200"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <Link
                :href="route('vendors.show', vendor.id)"
                class="text-sm text-blue-600 hover:text-blue-700 font-semibold hover:underline transition-colors duration-200 flex items-center"
              >
                View Details
                <ArrowRight class="w-4 h-4 ml-1" />
              </Link>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Empty State -->
      <Card v-else class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
        <CardContent class="p-16 text-center">
          <div class="w-24 h-24 mx-auto mb-6 bg-gradient-to-br from-blue-100 to-purple-100 rounded-full flex items-center justify-center">
            <Building2 class="w-12 h-12 text-blue-500" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No vendors found</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            {{ searchQuery ? 'Try adjusting your search criteria or' : '' }}
            Create your first vendor to start managing partnerships.
          </p>
          <Link
            v-if="canManageMasterData()"
            :href="route('vendors.create')"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Create New Vendor
          </Link>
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
            <span v-if="vendorToDelete?.order_costs_count && vendorToDelete.order_costs_count > 0" class="block mt-2 text-red-600">
              This vendor has {{ vendorToDelete.order_costs_count }} order costs and cannot be deleted.
            </span>
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button variant="outline" @click="isDeleteDialogOpen = false">
            Cancel
          </Button>
          <Button 
            v-if="!vendorToDelete?.order_costs_count || vendorToDelete.order_costs_count === 0"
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

<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Plus, Search, Edit, Trash2, Eye, Building2, Mail, Phone, MapPin, User, FileText, Car, Globe, X, ArrowRight, DollarSign } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface Vendor {
    id: number;
    company: string;
    type: string;
    address: string;
    city: string;
    pic: string;
    title_pic: string;
    phone: string;
    moda: string;
    fleet: string;
    area_service_coverage: string;
    order_costs_count: number;
    price_lists_count: number;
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

// Computed properties for stats
const ptVendorsCount = computed(() => {
    return props.vendors.data.filter(vendor => vendor.type === 'pt').length;
});

const cvVendorsCount = computed(() => {
    return props.vendors.data.filter(vendor => vendor.type === 'cv').length;
});

const totalOrdersCount = computed(() => {
    return props.vendors.data.reduce((total, vendor) => total + (vendor.order_costs_count || 0), 0);
});

const totalPriceListsCount = computed(() => {
    return props.vendors.data.reduce((total, vendor) => total + (vendor.price_lists_count || 0), 0);
});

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

<style scoped>
.line-clamp-1 {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
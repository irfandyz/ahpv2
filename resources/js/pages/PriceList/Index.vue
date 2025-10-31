<template>
  <Head title="Price List AHP" />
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
                  <DollarSign class="h-8 w-8 text-white" />
                </div>
              </div>
            </div>
            <div class="text-white">
              <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Price Lists</h1>
              <p class="mt-2 text-lg text-blue-200">Manage internal price lists for shipping operations</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <button
              v-if="canManagePriceLists()"
              @click="openAddDialog"
              class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
            >
              <Plus class="mr-3 h-5 w-5" />
              Add New Price List
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
      <!-- Success/Error Messages -->
      <div v-if="($page.props.flash as any)?.success" class="mb-6 bg-green-50 border-l-4 border-green-400 rounded-lg p-4 shadow-sm">
        <p class="text-green-800 font-medium">{{ ($page.props.flash as any)?.success }}</p>
      </div>

      <div v-if="($page.props.flash as any)?.error" class="mb-6 bg-red-50 border-l-4 border-red-400 rounded-lg p-4 shadow-sm">
        <p class="text-red-800 font-medium">{{ ($page.props.flash as any)?.error }}</p>
      </div>

      <!-- Search and Filter Section -->
      <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <Search class="h-6 w-6 text-blue-600" />
            <span>Search & Filters</span>
          </CardTitle>
          <CardDescription class="text-gray-600 mt-2">
            Find price lists quickly by origin, destination, or description.
          </CardDescription>
        </CardHeader>
        <CardContent class="p-6">
          <div class="flex flex-col md:flex-row items-center space-y-4 md:space-y-0 md:space-x-4">
            <div class="flex-1 relative w-full">
              <Search class="absolute left-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
              <Input
                v-model="searchQuery"
                type="text"
                placeholder="Search price lists by origin, destination, unit type, or description..."
                class="pl-12 pr-12 h-12 rounded-xl border-gray-200 bg-white transition-all duration-300 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 hover:border-gray-300"
              />
              <button
                v-if="searchQuery"
                @click="clearSearch"
                class="absolute right-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400 hover:text-gray-600 transition-colors duration-200"
              >
                <X class="h-5 w-5" />
              </button>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Price Lists Table -->
      <div v-if="filteredPriceLists.length > 0" class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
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
                <th v-if="canManagePriceLists()" class="px-6 py-4 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr 
                v-for="priceList in paginatedPriceLists" 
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
                    <span class="text-sm font-semibold text-green-700">{{ displayPricePerKg(priceList) }}</span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="w-2 h-2 bg-blue-500 rounded-full mr-2"></div>
                    <span class="text-sm font-semibold text-blue-700">{{ displayPricePerUnit(priceList) }}</span>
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
                <td v-if="canManagePriceLists()" class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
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

      <!-- Empty State -->
      <div v-else class="text-center py-6">
        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
          <DollarSign class="h-5 w-5 text-blue-600" />
        </div>
        <h3 class="text-sm font-semibold text-gray-900 mb-1">No Price Lists Yet</h3>
        <p class="text-xs text-gray-500 mb-4">Get started by creating your first price list.</p>
        <button
          v-if="canManagePriceLists()"
          @click="openAddDialog"
          class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors duration-200"
        >
          <Plus class="mr-1 h-4 w-4" />
          Add Price List
        </button>
      </div>

      <!-- Pagination -->
      <div v-if="filteredPriceLists.length > pageSize" class="mt-8 flex justify-center">
        <nav class="flex items-center space-x-2">
          <button
            @click="currentPage = Math.max(1, currentPage - 1)"
            :disabled="currentPage === 1"
            class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Previous
          </button>
          
          <span class="px-3 py-2 text-sm text-gray-700">
            Page {{ currentPage }} of {{ totalPages }}
          </span>
          
          <button
            @click="currentPage = Math.min(totalPages, currentPage + 1)"
            :disabled="currentPage === totalPages"
            class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Next
          </button>
        </nav>
      </div>
    </div>

    <!-- Add Price List Dialog -->
    <Dialog v-model:open="showAddDialog">
      <DialogContent class="sm:max-w-[425px]">
        <DialogHeader>
          <DialogTitle>Add New Price List</DialogTitle>
          <DialogDescription>
            Create a new price list for shipping operations.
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
              <p v-if="addForm.errors.origin" class="text-red-500 text-xs mt-1">{{ addForm.errors.origin }}</p>
            </div>
            <div>
              <Label for="add-destination">Destination</Label>
              <Input
                id="add-destination"
                v-model="addForm.destination"
                placeholder="Enter destination"
                :class="{ 'border-red-500': addForm.errors.destination }"
              />
              <p v-if="addForm.errors.destination" class="text-red-500 text-xs mt-1">{{ addForm.errors.destination }}</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <Label for="add-price-per-kg">Price per KG</Label>
              <Input
                id="add-price-per-kg"
                v-model="addForm.price_per_kg"
                type="number"
                placeholder="0"
                :class="{ 'border-red-500': addForm.errors.price_per_kg }"
              />
              <p v-if="addForm.errors.price_per_kg" class="text-red-500 text-xs mt-1">{{ addForm.errors.price_per_kg }}</p>
            </div>
            <div>
              <Label for="add-price-per-unit">Price per Unit</Label>
              <Input
                id="add-price-per-unit"
                v-model="addForm.price_per_unit"
                type="number"
                placeholder="0"
                :class="{ 'border-red-500': addForm.errors.price_per_unit }"
              />
              <p v-if="addForm.errors.price_per_unit" class="text-red-500 text-xs mt-1">{{ addForm.errors.price_per_unit }}</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <Label for="add-unit-type">Unit Type</Label>
              <Input
                id="add-unit-type"
                v-model="addForm.unit_type"
                placeholder="kg, ton, 20ft, etc."
                :class="{ 'border-red-500': addForm.errors.unit_type }"
              />
              <p v-if="addForm.errors.unit_type" class="text-red-500 text-xs mt-1">{{ addForm.errors.unit_type }}</p>
            </div>
            <div>
              <Label for="add-min-weight">Min Weight (kg)</Label>
              <Input
                id="add-min-weight"
                v-model="addForm.min_weight_kg"
                type="number"
                placeholder="0"
                :class="{ 'border-red-500': addForm.errors.min_weight_kg }"
              />
              <p v-if="addForm.errors.min_weight_kg" class="text-red-500 text-xs mt-1">{{ addForm.errors.min_weight_kg }}</p>
            </div>
          </div>
          <div>
            <Label for="add-description">Description</Label>
            <Textarea
              id="add-description"
              v-model="addForm.description"
              placeholder="Optional description"
              :rows="3"
            />
          </div>
          <DialogFooter>
            <Button type="button" variant="outline" @click="closeAddDialog">Cancel</Button>
            <Button type="submit" :disabled="addForm.processing">
              {{ addForm.processing ? 'Creating...' : 'Create Price List' }}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Edit Price List Dialog -->
    <Dialog v-model:open="showEditDialog">
      <DialogContent class="sm:max-w-[425px]">
        <DialogHeader>
          <DialogTitle>Edit Price List</DialogTitle>
          <DialogDescription>
            Update the price list information.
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
              <p v-if="editForm.errors.origin" class="text-red-500 text-xs mt-1">{{ editForm.errors.origin }}</p>
            </div>
            <div>
              <Label for="edit-destination">Destination</Label>
              <Input
                id="edit-destination"
                v-model="editForm.destination"
                placeholder="Enter destination"
                :class="{ 'border-red-500': editForm.errors.destination }"
              />
              <p v-if="editForm.errors.destination" class="text-red-500 text-xs mt-1">{{ editForm.errors.destination }}</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <Label for="edit-price-per-kg">Price per KG</Label>
              <Input
                id="edit-price-per-kg"
                v-model="editForm.price_per_kg"
                type="number"
                placeholder="0"
                :class="{ 'border-red-500': editForm.errors.price_per_kg }"
              />
              <p v-if="editForm.errors.price_per_kg" class="text-red-500 text-xs mt-1">{{ editForm.errors.price_per_kg }}</p>
            </div>
            <div>
              <Label for="edit-price-per-unit">Price per Unit</Label>
              <Input
                id="edit-price-per-unit"
                v-model="editForm.price_per_unit"
                type="number"
                placeholder="0"
                :class="{ 'border-red-500': editForm.errors.price_per_unit }"
              />
              <p v-if="editForm.errors.price_per_unit" class="text-red-500 text-xs mt-1">{{ editForm.errors.price_per_unit }}</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <Label for="edit-unit-type">Unit Type</Label>
              <Input
                id="edit-unit-type"
                v-model="editForm.unit_type"
                placeholder="kg, ton, 20ft, etc."
                :class="{ 'border-red-500': editForm.errors.unit_type }"
              />
              <p v-if="editForm.errors.unit_type" class="text-red-500 text-xs mt-1">{{ editForm.errors.unit_type }}</p>
            </div>
            <div>
              <Label for="edit-min-weight">Min Weight (kg)</Label>
              <Input
                id="edit-min-weight"
                v-model="editForm.min_weight_kg"
                type="number"
                placeholder="0"
                :class="{ 'border-red-500': editForm.errors.min_weight_kg }"
              />
              <p v-if="editForm.errors.min_weight_kg" class="text-red-500 text-xs mt-1">{{ editForm.errors.min_weight_kg }}</p>
            </div>
          </div>
          <div>
            <Label for="edit-description">Description</Label>
            <Textarea
              id="edit-description"
              v-model="editForm.description"
              placeholder="Optional description"
              :rows="3"
            />
          </div>
          <DialogFooter>
            <Button type="button" variant="outline" @click="closeEditDialog">Cancel</Button>
            <Button type="submit" :disabled="editForm.processing">
              {{ editForm.processing ? 'Updating...' : 'Update Price List' }}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Delete Confirmation Dialog -->
    <Dialog v-model:open="showDeleteDialog">
      <DialogContent class="sm:max-w-[425px]">
        <DialogHeader>
          <DialogTitle>Delete Price List</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete this price list? This action cannot be undone.
          </DialogDescription>
        </DialogHeader>
        <div v-if="selectedPriceList" class="py-4">
          <div class="bg-gray-50 rounded-lg p-4">
            <h4 class="font-semibold text-gray-900">{{ selectedPriceList.origin }} → {{ selectedPriceList.destination }}</h4>
            <p class="text-sm text-gray-600 mt-1">{{ selectedPriceList.unit_type }} • Min: {{ selectedPriceList.min_weight_kg }} kg</p>
            <div class="mt-2 flex space-x-4 text-sm">
              <span class="text-green-600 font-medium">{{ selectedPriceList.formatted_price_per_kg }}</span>
              <span class="text-blue-600 font-medium">{{ selectedPriceList.formatted_price_per_unit }}</span>
            </div>
          </div>
        </div>
        <DialogFooter>
          <Button type="button" variant="outline" @click="closeDeleteDialog">Cancel</Button>
          <Button type="button" variant="destructive" @click="confirmDelete" :disabled="deleteForm.processing">
            {{ deleteForm.processing ? 'Deleting...' : 'Delete Price List' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Badge } from '@/components/ui/badge';
import { DollarSign, Plus, Search, Edit, Trash2, X, MapPin, Package } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface PriceList {
    id: number;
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
    priceLists: PriceList[];
    filters: {
        search?: string;
    };
}

const props = defineProps<Props>();
const { canManagePriceLists } = useRole();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Master Data', href: '/vendors' },
    { title: 'Price Lists', href: '/price-lists' },
];

const searchQuery = ref(props.filters.search || '');
const currentPage = ref(1);
const pageSize = ref(12);
// Formatting helpers
const formatCurrency = (amount: number) => {
  if (amount === null || amount === undefined) return '';
  try {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);
  } catch {
    return amount.toString();
  }
};

const displayPricePerKg = (pl: PriceList) => pl.formatted_price_per_kg || formatCurrency(pl.price_per_kg);
const displayPricePerUnit = (pl: PriceList) => pl.formatted_price_per_unit || formatCurrency(pl.price_per_unit);


// Dialog state
const showAddDialog = ref(false);
const showEditDialog = ref(false);
const showDeleteDialog = ref(false);
const selectedPriceList = ref<PriceList | null>(null);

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

const filteredPriceLists = computed(() => {
    if (!searchQuery.value) {
        return props.priceLists;
    }
    
    const query = searchQuery.value.toLowerCase();
    return props.priceLists.filter(priceList => 
        priceList.origin.toLowerCase().includes(query) ||
        priceList.destination.toLowerCase().includes(query) ||
        priceList.unit_type.toLowerCase().includes(query) ||
        (priceList.description && priceList.description.toLowerCase().includes(query))
    );
});

const totalPages = computed(() => {
    return Math.ceil(filteredPriceLists.value.length / pageSize.value);
});

const paginatedPriceLists = computed(() => {
    const start = (currentPage.value - 1) * pageSize.value;
    const end = start + pageSize.value;
    return filteredPriceLists.value.slice(start, end);
});

// Dialog functions
const openAddDialog = () => {
    showAddDialog.value = true;
    addForm.reset();
};

const closeAddDialog = () => {
    showAddDialog.value = false;
    addForm.reset();
};

const openEditDialog = (priceList: PriceList) => {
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

const openDeleteDialog = (priceList: PriceList) => {
    selectedPriceList.value = priceList;
    showDeleteDialog.value = true;
};

const closeDeleteDialog = () => {
    showDeleteDialog.value = false;
    selectedPriceList.value = null;
};

// Form submissions
const submitAddForm = () => {
    addForm.post(route('price-lists.store'), {
        onSuccess: () => {
            closeAddDialog();
        },
    });
};

const submitEditForm = () => {
    if (!selectedPriceList.value) return;
    
    editForm.put(route('price-lists.update', selectedPriceList.value.id), {
        onSuccess: () => {
            closeEditDialog();
        },
    });
};

const confirmDelete = () => {
    if (!selectedPriceList.value) return;
    
    deleteForm.delete(route('price-lists.destroy', selectedPriceList.value.id), {
        onSuccess: () => {
            closeDeleteDialog();
        },
    });
};

const clearSearch = () => {
    searchQuery.value = '';
};
</script>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>

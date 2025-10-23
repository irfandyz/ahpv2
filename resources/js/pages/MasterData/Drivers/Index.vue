<template>
  <Head title="Drivers" />
  <AppLayout :breadcrumbs="breadcrumbItems">
    <!-- Modern Header with Gradient Background -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
      <div class="absolute inset-0 bg-black/20"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center">
          <div class="flex items-center justify-center mb-6">
            <div class="p-4 bg-white/10 backdrop-blur-sm rounded-2xl">
              <Car class="h-12 w-12 text-white" />
            </div>
          </div>
          <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
            Drivers
          </h1>
          <p class="text-xl text-white/80 mb-8 max-w-2xl mx-auto">
            Manage drivers for shipping operations and fleet management
          </p>
          
          <!-- Action Buttons -->
          <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <Link
              v-if="canManageMasterData()"
              :href="route('drivers.create')"
              class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1 font-semibold"
            >
              <Plus class="h-5 w-5 mr-2" />
              Add New Driver
            </Link>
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
                placeholder="Search drivers by name, phone, email, or address..."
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

      <!-- Drivers Stats -->
      <div v-if="filteredDrivers.length > 0" class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Car class="h-6 w-6 text-blue-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ drivers.length }}</div>
              <div class="text-sm text-gray-600">Total Drivers</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Mail class="h-6 w-6 text-green-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ driversWithEmailCount }}</div>
              <div class="text-sm text-gray-600">With Email</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Phone class="h-6 w-6 text-purple-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ driversWithPhoneCount }}</div>
              <div class="text-sm text-gray-600">With Phone</div>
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
        </div>
      </div>

      <!-- Drivers Grid -->
      <div v-if="filteredDrivers.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <Card
          v-for="driver in filteredDrivers"
          :key="driver.id"
          class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 overflow-hidden group"
        >
          <!-- Driver Header -->
          <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
            <div class="flex items-start justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                  <Car class="h-6 w-6 text-blue-600" />
                </div>
                <div>
                  <CardTitle class="text-lg font-semibold text-gray-900 line-clamp-1">{{ driver.name }}</CardTitle>
                  <CardDescription class="text-sm text-gray-600 mt-1">
                    {{ driver.address || 'No address provided' }}
                  </CardDescription>
                </div>
              </div>
              <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                  Driver
                </span>
              </div>
            </div>
          </CardHeader>

          <CardContent class="p-6">
            <!-- Contact Information -->
            <div class="space-y-4">
              <div v-if="driver.phone" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center">
                  <Phone class="h-4 w-4 text-green-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Phone</div>
                  <div class="text-sm text-gray-600">{{ driver.phone }}</div>
                </div>
              </div>

              <div v-if="driver.email" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center">
                  <Mail class="h-4 w-4 text-purple-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Email</div>
                  <div class="text-sm text-gray-600">{{ driver.email }}</div>
                </div>
              </div>

              <!-- License Information -->
              <div v-if="driver.license_number" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-red-100 rounded-lg flex items-center justify-center">
                  <IdCard class="h-4 w-4 text-orange-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">License Number</div>
                  <div class="text-sm text-gray-600">{{ driver.license_number }}</div>
                </div>
              </div>

              <!-- Status -->
              <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg flex items-center justify-center">
                  <Circle class="h-4 w-4" :class="driver.status === 'active' ? 'text-green-600' : 'text-red-600'" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Status</div>
                  <div class="text-sm" :class="driver.status === 'active' ? 'text-green-600' : 'text-red-600'">
                    {{ driver.status === 'active' ? 'Active' : 'Inactive' }}
                  </div>
                </div>
              </div>

              <!-- Orders Count -->
              <div class="flex items-center space-x-3 pt-2 border-t border-gray-100">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                  <FileText class="h-4 w-4 text-blue-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Orders</div>
                  <div class="text-sm text-gray-600">{{ driver.orders_count || 0 }} orders</div>
                </div>
              </div>
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100 mt-4">
              <div class="flex space-x-2">
                <Button variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-blue-300/70 hover:bg-blue-50 text-gray-600 hover:text-blue-600 transition-all duration-200">
                  <Link :href="route('drivers.show', driver.id)">
                    <Eye class="h-4 w-4" />
                  </Link>
                </Button>
                <Button v-if="canManageMasterData()" variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-green-300/70 hover:bg-green-50 text-gray-600 hover:text-green-600 transition-all duration-200">
                  <Link :href="route('drivers.edit', driver.id)">
                    <Edit class="h-4 w-4" />
                  </Link>
                </Button>
                <Button 
                  v-if="canManageMasterData()"
                  variant="outline" 
                  size="sm" 
                  @click="deleteDriver(driver)"
                  class="rounded-xl border-gray-200 hover:border-red-300/70 hover:bg-red-50 text-gray-600 hover:text-red-600 transition-all duration-200"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <Link
                :href="route('drivers.show', driver.id)"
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
            <Car class="w-12 h-12 text-blue-500" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No drivers found</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            {{ searchQuery ? 'Try adjusting your search criteria or' : '' }}
            Create your first driver to start managing fleet operations.
          </p>
          <Link
            v-if="canManageMasterData()"
            :href="route('drivers.create')"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Create New Driver
          </Link>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Plus, Search, Edit, Trash2, Eye, Car, Mail, Phone, FileText, X, ArrowRight, IdCard, Circle } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface Driver {
    id: number;
    name: string;
    phone?: string;
    email?: string;
    address?: string;
    license_number?: string;
    status?: string;
    orders_count: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    drivers: Driver[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Drivers',
        href: '/drivers',
    },
];

const { canManageMasterData } = useRole();

const searchQuery = ref('');

const deleteForm = useForm({});

const filteredDrivers = computed(() => {
    if (!searchQuery.value) return props.drivers;
    
    return props.drivers.filter(driver =>
        driver.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        (driver.phone && driver.phone.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
        (driver.email && driver.email.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
        (driver.address && driver.address.toLowerCase().includes(searchQuery.value.toLowerCase()))
    );
});

// Computed properties for stats
const driversWithEmailCount = computed(() => {
    return props.drivers.filter(driver => driver.email).length;
});

const driversWithPhoneCount = computed(() => {
    return props.drivers.filter(driver => driver.phone).length;
});

const totalOrdersCount = computed(() => {
    return props.drivers.reduce((total, driver) => total + (driver.orders_count || 0), 0);
});

const deleteDriver = (driver: Driver) => {
    if (confirm(`Are you sure you want to delete "${driver.name}"? This action cannot be undone.`)) {
        deleteForm.delete(`/drivers/${driver.id}`);
    }
};

const clearSearch = () => {
    searchQuery.value = '';
};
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
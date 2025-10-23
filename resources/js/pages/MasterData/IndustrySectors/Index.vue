<template>
  <Head title="Industry Sectors" />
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
                  <Building class="h-8 w-8 text-white" />
                </div>
              </div>
            </div>
            <div class="text-white">
              <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Industry Sectors</h1>
              <p class="mt-2 text-lg text-blue-200">Manage industry sectors for business categorization</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <Link
              v-if="canManageMasterData()"
              :href="route('industry-sectors.create')"
              class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
            >
              <Plus class="mr-3 h-5 w-5" />
              Add New Industry Sector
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
                placeholder="Search industry sectors by name or description..."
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

      <!-- Industry Sectors Stats -->
      <div v-if="filteredSectors.length > 0" class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Building class="h-6 w-6 text-blue-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ industrySectors.length }}</div>
              <div class="text-sm text-gray-600">Total Sectors</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <FileText class="h-6 w-6 text-green-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ totalOrdersCount }}</div>
              <div class="text-sm text-gray-600">Total Orders</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <TrendingUp class="h-6 w-6 text-purple-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ averageOrdersPerSector }}</div>
              <div class="text-sm text-gray-600">Avg Orders/Sector</div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Industry Sectors Grid -->
      <div v-if="filteredSectors.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <Card
          v-for="sector in filteredSectors"
          :key="sector.id"
          class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 overflow-hidden group"
        >
          <!-- Sector Header -->
          <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
            <div class="flex items-start justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                  <Building class="h-6 w-6 text-blue-600" />
                </div>
                <div>
                  <CardTitle class="text-lg font-semibold text-gray-900 line-clamp-1">{{ sector.name }}</CardTitle>
                  <CardDescription class="text-sm text-gray-600 mt-1">
                    {{ sector.description || 'No description provided' }}
                  </CardDescription>
                </div>
              </div>
              <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                  Sector
                </span>
              </div>
            </div>
          </CardHeader>

          <CardContent class="p-6">
            <!-- Sector Information -->
            <div class="space-y-4">
              <div v-if="sector.description" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center">
                  <FileText class="h-4 w-4 text-green-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Description</div>
                  <div class="text-sm text-gray-600">{{ sector.description }}</div>
                </div>
              </div>

              <!-- Orders Count -->
              <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center">
                  <FileText class="h-4 w-4 text-purple-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Orders</div>
                  <div class="text-sm text-gray-600">{{ sector.orders_count || 0 }} orders</div>
                </div>
              </div>

              <!-- Created Date -->
              <div class="flex items-center space-x-3 pt-2 border-t border-gray-100">
                <div class="w-8 h-8 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg flex items-center justify-center">
                  <Calendar class="h-4 w-4 text-gray-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Created</div>
                  <div class="text-sm text-gray-600">{{ formatDate(sector.created_at) }}</div>
                </div>
              </div>
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100 mt-4">
              <div class="flex space-x-2">
                <Button v-if="canManageMasterData()" variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-green-300/70 hover:bg-green-50 text-gray-600 hover:text-green-600 transition-all duration-200">
                  <Link :href="route('industry-sectors.edit', sector.id)">
                    <Edit class="h-4 w-4" />
                  </Link>
                </Button>
                <Button 
                  v-if="canManageMasterData()"
                  variant="outline" 
                  size="sm" 
                  @click="deleteSector(sector)"
                  class="rounded-xl border-gray-200 hover:border-red-300/70 hover:bg-red-50 text-gray-600 hover:text-red-600 transition-all duration-200"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <div class="text-sm text-gray-500">
                {{ sector.orders_count || 0 }} orders
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Empty State -->
      <Card v-else class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
        <CardContent class="p-16 text-center">
          <div class="w-24 h-24 mx-auto mb-6 bg-gradient-to-br from-blue-100 to-purple-100 rounded-full flex items-center justify-center">
            <Building class="w-12 h-12 text-blue-500" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No industry sectors found</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            {{ searchQuery ? 'Try adjusting your search criteria or' : '' }}
            Create your first industry sector to start categorizing orders.
          </p>
          <Link
            v-if="canManageMasterData()"
            :href="route('industry-sectors.create')"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Create New Industry Sector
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
import { Plus, Search, Edit, Trash2, Building, FileText, X, Calendar, TrendingUp } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface IndustrySector {
    id: number;
    name: string;
    description: string;
    orders_count: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    industrySectors: IndustrySector[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Industry Sectors',
        href: '/industry-sectors',
    },
];

const { canManageMasterData } = useRole();

const searchQuery = ref('');

const deleteForm = useForm({});

const filteredSectors = computed(() => {
    if (!searchQuery.value) return props.industrySectors;
    
    return props.industrySectors.filter(sector =>
        sector.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        sector.description.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
});

// Computed properties for stats
const totalOrdersCount = computed(() => {
    return props.industrySectors.reduce((total, sector) => total + (sector.orders_count || 0), 0);
});

const averageOrdersPerSector = computed(() => {
    if (props.industrySectors.length === 0) return 0;
    return Math.round(totalOrdersCount.value / props.industrySectors.length);
});

const deleteSector = (sector: IndustrySector) => {
    if (confirm(`Are you sure you want to delete "${sector.name}"? This action cannot be undone.`)) {
        deleteForm.delete(`/industry-sectors/${sector.id}`);
    }
};

const clearSearch = () => {
    searchQuery.value = '';
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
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
<template>
  <Head title="Customers" />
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
                  <Users class="h-8 w-8 text-white" />
                </div>
              </div>
            </div>
            <div class="text-white">
              <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Customers</h1>
              <p class="mt-2 text-lg text-blue-200">Manage your customer database and track relationships</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <Link
              v-if="canManageMasterData()"
              :href="route('customers.create')"
              class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
            >
              <Plus class="mr-3 h-5 w-5" />
              Add New Customer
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
                placeholder="Search customers by name, email, phone, or PIC..."
                class="pl-10 w-full rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                @input="handleSearchInput"
                @keyup.enter="performSearch"
              />
              <div v-if="isSearching" class="absolute inset-y-0 right-0 flex items-center pr-3">
                <Loader class="h-5 w-5 animate-spin text-blue-500" />
              </div>
            </div>
            <div class="flex items-center space-x-3">
              <div class="flex items-center space-x-2">
                <Label class="text-sm font-medium text-gray-700">Show:</Label>
                <select
                  v-model="filters.per_page"
                  class="px-3 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-white transition-all duration-300"
                  @change="performSearch"
                >
                  <option value="10">10</option>
                  <option value="15">15</option>
                  <option value="25">25</option>
                  <option value="50">50</option>
                </select>
                <span class="text-sm text-gray-500">per page</span>
              </div>
              <Button
                v-if="hasSearchQuery"
                variant="outline"
                @click="clearSearch"
                class="shrink-0 rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300"
                title="Clear search and filters"
              >
                <X class="mr-2 h-4 w-4" />
                Clear
              </Button>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Customers Stats -->
      <div v-if="customers.data.length > 0" class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Users class="h-6 w-6 text-blue-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ customers.total }}</div>
              <div class="text-sm text-gray-600">Total Customers</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Mail class="h-6 w-6 text-green-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ customersWithEmailCount }}</div>
              <div class="text-sm text-gray-600">With Email</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Phone class="h-6 w-6 text-purple-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ customersWithPhoneCount }}</div>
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

      <!-- Customers Grid -->
      <div v-if="customers.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <Card
          v-for="customer in customers.data"
          :key="customer.id"
          class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 overflow-hidden group"
        >
          <!-- Customer Header -->
          <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
            <div class="flex items-start justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                  <Users class="h-6 w-6 text-blue-600" />
                </div>
                <div>
                  <CardTitle class="text-lg font-semibold text-gray-900 line-clamp-1">{{ customer.name }}</CardTitle>
                  <CardDescription class="text-sm text-gray-600 mt-1">
                    {{ customer.address || 'No address provided' }}
                  </CardDescription>
                </div>
              </div>
              <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                  Customer
                </span>
              </div>
            </div>
          </CardHeader>

          <CardContent class="p-6">
            <!-- Contact Information -->
            <div class="space-y-4">
              <div v-if="customer.phone" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center">
                  <Phone class="h-4 w-4 text-green-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Phone</div>
                  <div class="text-sm text-gray-600">{{ customer.phone }}</div>
                </div>
              </div>

              <div v-if="customer.email" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center">
                  <Mail class="h-4 w-4 text-purple-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Email</div>
                  <div class="text-sm text-gray-600">{{ customer.email }}</div>
                </div>
              </div>

              <!-- PIC Information -->
              <div v-if="customer.pic_name" class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-red-100 rounded-lg flex items-center justify-center">
                  <User class="h-4 w-4 text-orange-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">PIC</div>
                  <div class="text-sm text-gray-600">{{ customer.pic_name }}</div>
                  <div v-if="customer.pic_phone" class="text-sm text-gray-500">{{ customer.pic_phone }}</div>
                </div>
              </div>

              <!-- Orders Count -->
              <div class="flex items-center space-x-3 pt-2 border-t border-gray-100">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center">
                  <FileText class="h-4 w-4 text-blue-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Orders</div>
                  <div class="text-sm text-gray-600">{{ customer.orders_count || 0 }} orders</div>
                </div>
              </div>

              <!-- Created Date -->
              <div class="flex items-center space-x-3 pt-2 border-t border-gray-100">
                <div class="w-8 h-8 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg flex items-center justify-center">
                  <Calendar class="h-4 w-4 text-gray-600" />
                </div>
                <div>
                  <div class="text-sm font-medium text-gray-900">Created</div>
                  <div class="text-sm text-gray-600">{{ formatDate(customer.created_at) }}</div>
                </div>
              </div>
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100 mt-4">
              <div class="flex space-x-2">
                <Button variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-blue-300/70 hover:bg-blue-50 text-gray-600 hover:text-blue-600 transition-all duration-200">
                  <Link :href="route('customers.show', customer.id)">
                    <Eye class="h-4 w-4" />
                  </Link>
                </Button>
                <Button v-if="canManageMasterData()" variant="outline" size="sm" as-child class="rounded-xl border-gray-200 hover:border-green-300/70 hover:bg-green-50 text-gray-600 hover:text-green-600 transition-all duration-200">
                  <Link :href="route('customers.edit', customer.id)">
                    <Edit class="h-4 w-4" />
                  </Link>
                </Button>
                <Button 
                  v-if="canManageMasterData()"
                  variant="outline" 
                  size="sm" 
                  @click="deleteCustomer(customer)"
                  class="rounded-xl border-gray-200 hover:border-red-300/70 hover:bg-red-50 text-gray-600 hover:text-red-600 transition-all duration-200"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <Link
                :href="route('customers.show', customer.id)"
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
            <Users class="w-12 h-12 text-blue-500" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No customers found</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            {{ hasSearchQuery ? 'Try adjusting your search criteria or' : '' }}
            Create your first customer to start managing relationships.
          </p>
          <Link
            v-if="canManageMasterData()"
            :href="route('customers.create')"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Create New Customer
          </Link>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Plus, Search, Edit, Trash2, Eye, Users, Mail, Phone, User, FileText, Calendar, X, ArrowRight, Loader } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface Customer {
    id: number;
    name: string;
    address?: string;
    phone?: string;
    email?: string;
    pic_name?: string;
    pic_phone?: string;
    orders_count: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    customers: {
        data: Customer[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from?: number;
        to?: number;
    };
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
        title: 'Customers',
        href: '/customers',
    },
];

const searchQuery = ref(props.filters?.search ?? '');
const isSearching = ref(false);
const filters = ref({
    per_page: props.filters?.per_page ?? props.customers.per_page,
});

const deleteForm = useForm({});

// Computed properties
const hasSearchQuery = computed(() => searchQuery.value.trim() !== '');

const customersWithEmailCount = computed(() => {
    return props.customers.data.filter(customer => customer.email).length;
});

const customersWithPhoneCount = computed(() => {
    return props.customers.data.filter(customer => customer.phone).length;
});

const totalOrdersCount = computed(() => {
    return props.customers.data.reduce((total, customer) => total + (customer.orders_count || 0), 0);
});

const deleteCustomer = (customer: Customer) => {
    if (confirm(`Are you sure you want to delete "${customer.name}"? This action cannot be undone.`)) {
        deleteForm.delete(`/customers/${customer.id}`);
    }
};

const clearSearch = () => {
    searchQuery.value = '';
    performSearch();
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

const handleSearchInput = () => {
    isSearching.value = true;
};

const performSearch = () => {
    isSearching.value = true;
    router.get('/customers', {
        search: searchQuery.value,
        per_page: filters.value.per_page
    }, {
        preserveState: true,
        replace: true,
        onFinish: () => {
            isSearching.value = false;
        }
    });
};

// Debounced search
let searchDebounce: ReturnType<typeof setTimeout> | undefined;
watch(searchQuery, (value) => {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        performSearch();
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
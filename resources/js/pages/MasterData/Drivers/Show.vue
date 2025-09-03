<template>
  <AppLayout title="Driver Details">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold">Driver Details</h1>
          <p class="text-muted-foreground">View driver information and associated expeditions</p>
        </div>
        <div class="flex space-x-3">
          <Link :href="route('drivers.edit', driver.id)" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            <Icon name="edit" class="mr-2 h-4 w-4" />
            Edit Driver
          </Link>
          <Link :href="route('drivers.index')" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            <Icon name="arrow-left" class="mr-2 h-4 w-4" />
            Back to Drivers
          </Link>
        </div>
      </div>

      <!-- Driver Information -->
      <Card>
        <CardHeader>
          <CardTitle>Driver Information</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div class="space-y-4">
              <div>
                <Label class="text-sm font-medium text-gray-500">Name</Label>
                <p class="text-lg font-semibold">{{ driver.name }}</p>
              </div>
              <div>
                <Label class="text-sm font-medium text-gray-500">Phone</Label>
                <p class="text-base">{{ driver.phone || 'Not provided' }}</p>
              </div>
            </div>
            <div class="space-y-4">
              <div>
                <Label class="text-sm font-medium text-gray-500">Email</Label>
                <p class="text-base">{{ driver.email || 'Not provided' }}</p>
              </div>
              <div>
                <Label class="text-sm font-medium text-gray-500">Address</Label>
                <p class="text-base">{{ driver.address || 'Not provided' }}</p>
              </div>
            </div>
          </div>
          <div class="mt-6 pt-6 border-t border-gray-200">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
              <div>
                <Label class="text-sm font-medium text-gray-500">Created</Label>
                <p class="text-base">{{ formatDate(driver.created_at) }}</p>
              </div>
              <div>
                <Label class="text-sm font-medium text-gray-500">Last Updated</Label>
                <p class="text-base">{{ formatDate(driver.updated_at) }}</p>
              </div>
                             <div>
                 <Label class="text-sm font-medium text-gray-500">Total Expeditions</Label>
                 <p class="text-base font-semibold">{{ driver.expeditions?.length || 0 }}</p>
               </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Analytics Section -->
      <div v-if="analytics" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Completed Expeditions Analytics -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center">
              <Icon name="trending-up" class="h-5 w-5 mr-2 text-green-600" />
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
                <Label class="text-sm font-medium text-gray-500">Sales</Label>
                <p class="text-lg font-semibold text-green-600">{{ formatCurrency(analytics.completed.sales) }}</p>
              </div>
              <div>
                <Label class="text-sm font-medium text-gray-500">Costs</Label>
                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(analytics.completed.costs) }}</p>
              </div>
            </div>
            <div class="pt-4 border-t border-gray-200">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <Label class="text-sm font-medium text-gray-500">Profit</Label>
                  <p class="text-lg font-semibold" :class="analytics.completed.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ formatCurrency(analytics.completed.profit) }}
                  </p>
                </div>
                <div>
                  <Label class="text-sm font-medium text-gray-500">Margin</Label>
                  <p class="text-lg font-semibold" :class="analytics.completed.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ analytics.completed.profit_margin.toFixed(1) }}%
                  </p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Other Status Expeditions Analytics -->
        <Card>
        <CardHeader>
            <CardTitle class="flex items-center">
              <Icon name="trending-down" class="h-5 w-5 mr-2 text-orange-600" />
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
                <Label class="text-sm font-medium text-gray-500">Sales</Label>
                <p class="text-lg font-semibold text-orange-600">{{ formatCurrency(analytics.other.sales) }}</p>
              </div>
              <div>
                <Label class="text-sm font-medium text-gray-500">Costs</Label>
                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(analytics.other.costs) }}</p>
              </div>
            </div>
            <div class="pt-4 border-t border-gray-200">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <Label class="text-sm font-medium text-gray-500">Profit</Label>
                  <p class="text-lg font-semibold" :class="analytics.other.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ formatCurrency(analytics.other.profit) }}
                  </p>
                </div>
                <div>
                  <Label class="text-sm font-medium text-gray-500">Margin</Label>
                  <p class="text-lg font-semibold" :class="analytics.other.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ analytics.other.profit_margin.toFixed(1) }}%
                  </p>
                </div>
              </div>
          </div>
        </CardContent>
      </Card>

        <!-- Total Performance -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center">
              <Icon name="calculator" class="h-5 w-5 mr-2 text-blue-600" />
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
                <Label class="text-sm font-medium text-gray-500">Total Sales</Label>
                <p class="text-lg font-semibold text-blue-600">{{ formatCurrency(analytics.total.sales) }}</p>
              </div>
              <div>
                <Label class="text-sm font-medium text-gray-500">Total Costs</Label>
                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(analytics.total.costs) }}</p>
              </div>
            </div>
            <div class="pt-4 border-t border-gray-200">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <Label class="text-sm font-medium text-gray-500">Total Profit</Label>
                  <p class="text-lg font-semibold" :class="analytics.total.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ formatCurrency(analytics.total.profit) }}
                  </p>
                </div>
                <div>
                  <Label class="text-sm font-medium text-gray-500">Total Margin</Label>
                  <p class="text-lg font-semibold" :class="analytics.total.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ analytics.total.profit_margin.toFixed(1) }}%
                  </p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- No Analytics Message -->
      <Card v-else>
        <CardContent class="text-center py-8">
          <Icon name="bar-chart" class="mx-auto h-12 w-12 text-gray-400 mb-4" />
          <h3 class="text-lg font-medium text-gray-900 mb-2">Analytics Not Available</h3>
          <p class="text-gray-500">Financial analytics will be displayed here when the driver has associated expeditions with cost data.</p>
        </CardContent>
      </Card>

      <!-- Expedition History Section -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center">
            <Icon name="history" class="h-5 w-5 mr-2 text-orange-600" />
            Expedition History
            <Badge variant="secondary" class="ml-2">{{ driver.expeditions?.length || 0 }}</Badge>
          </CardTitle>
          <CardDescription>
            Complete history of expeditions associated with this driver with financial details
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="driver.expeditions && driver.expeditions.length > 0" class="space-y-4">
            <!-- Display expeditions based on current page -->
            <div v-for="expedition in displayedExpeditions" :key="expedition.id" 
                 class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
              <div class="flex items-center space-x-4">
                <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                  <Icon name="package" class="h-5 w-5 text-blue-600" />
                </div>
                <div>
                  <h4 class="font-medium text-gray-900">{{ getExpeditionTitle(expedition) }}</h4>
                  <p v-if="expedition.description" class="text-sm text-gray-600">
                    {{ expedition.description }}
                  </p>
                  <div class="flex items-center space-x-4 mt-2">
                    <div class="flex items-center space-x-2">
                      <Icon name="calendar" class="h-3 w-3 text-gray-400" />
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
                <Badge variant="outline">{{ expedition.status || 'Unknown' }}</Badge>
                <Badge variant="secondary" class="text-xs">{{ expedition.expedition_type || 'N/A' }}</Badge>
              </div>
            </div>
            
            <!-- Load More Button -->
            <div v-if="hasMoreExpeditions" class="text-center pt-4">
              <Button 
                variant="outline" 
                @click="loadMoreExpeditions"
                class="w-full"
              >
                <Icon name="chevron-down" class="mr-2 h-4 w-4" />
                Show {{ Math.min(10, remainingExpeditions) }} More
              </Button>
            </div>
            
            <!-- Show All Button -->
            <div v-if="!hasMoreExpeditions && driver.expeditions && driver.expeditions.length > 10" class="text-center pt-4">
              <Button 
                variant="outline" 
                @click="showAllExpeditions"
                class="w-full"
              >
                <Icon name="eye" class="mr-2 h-4 w-4" />
                Show All Expeditions
              </Button>
            </div>
          </div>
          <div v-else class="text-center py-8">
            <Icon name="package" class="h-12 w-12 text-gray-400 mx-auto mb-4" />
          <h3 class="text-lg font-medium text-gray-900 mb-2">No Expeditions Yet</h3>
            <p class="text-gray-500">This driver hasn't been associated with any expeditions yet.</p>
          </div>
        </CardContent>
      </Card>

      <!-- Actions -->
      <Card>
        <CardHeader>
          <CardTitle>Actions</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="flex space-x-3">
            <Button variant="outline" as-child>
              <Link :href="route('drivers.edit', driver.id)">
                <Icon name="edit" class="mr-2 h-4 w-4" />
                Edit Driver
              </Link>
            </Button>
            <Button 
              variant="destructive" 
              @click="deleteDriver"
              class="text-red-600 hover:text-red-700"
            >
              <Icon name="trash" class="mr-2 h-4 w-4" />
              Delete Driver
            </Button>
          </div>
        </CardContent>
      </Card>
    </div>

    <!-- Delete Confirmation Dialog -->
    <Dialog v-model:open="showDeleteDialog">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete Driver</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete "{{ driver.name }}"? This action cannot be undone.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button variant="outline" @click="showDeleteDialog = false">
            Cancel
          </Button>
          <Button 
            variant="destructive" 
            @click="confirmDelete"
            :disabled="isDeleting"
          >
            <Icon v-if="isDeleting" name="loader" class="mr-2 h-4 w-4 animate-spin" />
            {{ isDeleting ? 'Deleting...' : 'Delete' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'
import Badge from '@/components/ui/badge/Badge.vue'
import Card from '@/components/ui/card/Card.vue'
import CardContent from '@/components/ui/card/CardContent.vue'
import CardDescription from '@/components/ui/card/CardDescription.vue'
import CardHeader from '@/components/ui/card/CardHeader.vue'
import CardTitle from '@/components/ui/card/CardTitle.vue'
import Dialog from '@/components/ui/dialog/Dialog.vue'
import DialogContent from '@/components/ui/dialog/DialogContent.vue'
import DialogDescription from '@/components/ui/dialog/DialogDescription.vue'
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue'
import DialogHeader from '@/components/ui/dialog/DialogHeader.vue'
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue'
import Label from '@/components/ui/label/Label.vue'

interface Expedition {
  id: number
  order_number: string
  origin: string
  destination: string
  expedition_type?: string
  description?: string
  status?: string
  created_at: string
  fleet_costs?: {
    sales_amount: number
    total_cost: number
  }
  vendor_costs?: {
    sales_amount: number
    total_cost: number
  }
}

interface DriverAnalytics {
  completed: {
    count: number
    sales: number
    costs: number
    profit: number
    profit_margin: number
  }
  other: {
    count: number
    sales: number
    costs: number
    profit: number
    profit_margin: number
  }
  total: {
    count: number
    sales: number
    costs: number
    profit: number
    profit_margin: number
  }
}

interface Driver {
  id: number
  name: string
  phone?: string
  email?: string
  address?: string
  created_at: string
  updated_at: string
  expeditions?: Expedition[]
}

interface Props {
  driver: Driver
  analytics?: DriverAnalytics
}

const props = defineProps<Props>()
const showDeleteDialog = ref(false)
const isDeleting = ref(false)

// Pagination state
const expeditionsPerPage = ref(10)
const currentPage = ref(1)
const showAll = ref(false)

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
  const month = monthNames[date.getMonth()]
  const year = date.getFullYear()
  return `${day}-${month}-${year}`
}

const formatCurrency = (amount: number | undefined) => {
  if (amount === undefined || amount === null) {
    return 'Rp 0'
  }
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount)
}

const getExpeditionTitle = (expedition: Expedition) => {
  return `${expedition.order_number} - ${expedition.origin} → ${expedition.destination}`;
};

const getExpeditionSales = (expedition: Expedition) => {
  if (expedition.expedition_type === 'fleet' && expedition.fleet_costs?.sales_amount) {
    return expedition.fleet_costs.sales_amount;
  }
  if (expedition.expedition_type === 'vendor' && expedition.vendor_costs?.sales_amount) {
    return expedition.vendor_costs.sales_amount;
  }
  return 0;
};

const getExpeditionCost = (expedition: Expedition) => {
  if (expedition.expedition_type === 'fleet' && expedition.fleet_costs?.total_cost) {
    return expedition.fleet_costs.total_cost;
  }
  if (expedition.expedition_type === 'vendor' && expedition.vendor_costs?.total_cost) {
    return expedition.vendor_costs.total_cost;
  }
  return 0;
};

// Computed properties for pagination
const displayedExpeditions = computed(() => {
  if (!props.driver.expeditions) return []
  if (showAll.value) return props.driver.expeditions
  return props.driver.expeditions.slice(0, currentPage.value * expeditionsPerPage.value)
})

const hasMoreExpeditions = computed(() => {
  if (!props.driver.expeditions) return false
  if (showAll.value) return false
  return currentPage.value * expeditionsPerPage.value < props.driver.expeditions.length
})

const remainingExpeditions = computed(() => {
  if (!props.driver.expeditions) return 0
  if (showAll.value) return 0
  return props.driver.expeditions.length - (currentPage.value * expeditionsPerPage.value)
})

const getStatusVariant = (status: string | undefined) => {
  switch (status?.toLowerCase()) {
    case 'active':
    case 'completed':
      return 'default'
    case 'pending':
      return 'secondary'
    case 'cancelled':
      return 'destructive'
    default:
      return 'outline'
  }
}

// Pagination methods
const loadMoreExpeditions = () => {
  currentPage.value++
}

const showAllExpeditions = () => {
  showAll.value = true
}

const deleteDriver = () => {
  showDeleteDialog.value = true
}

const confirmDelete = () => {
  isDeleting.value = true
  router.delete(route('drivers.destroy', props.driver.id), {
    onFinish: () => {
      isDeleting.value = false
      showDeleteDialog.value = false
    }
  })
}
</script>

<template>
  <AppLayout :title="`Expedition ${expedition.order_number}`">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Expedition Details</h1>
          <p class="text-muted-foreground">View detailed information for expedition {{ expedition.order_number }}</p>
        </div>
        <div class="flex items-center space-x-3">
          <Button variant="outline" as-child>
            <Link :href="route('expeditions.edit', expedition.id)">
              <Icon name="edit" class="h-4 w-4 mr-2" />
              Edit Expedition
            </Link>
          </Button>
          <Button variant="outline" as-child>
            <Link :href="route('expeditions.index')">
              <Icon name="arrow-left" class="h-4 w-4 mr-2" />
              Back to List
            </Link>
          </Button>
        </div>
      </div>

      <!-- Success/Error Messages -->
      <div v-if="($page.props.flash as any)?.success" class="bg-green-50 border border-green-200 rounded-lg p-4">
        <p class="text-green-800">{{ ($page.props.flash as any)?.success }}</p>
      </div>
      
      <div v-if="($page.props.flash as any)?.error" class="bg-red-50 border border-red-200 rounded-lg p-4">
        <p class="text-red-800">{{ ($page.props.flash as any)?.error }}</p>
      </div>

      <!-- Expedition Information -->
      <Card>
        <CardHeader>
          <div class="flex items-center justify-between">
            <div>
              <CardTitle class="flex items-center space-x-3">
                <Icon name="truck" class="h-6 w-6 text-blue-600" />
                <span>{{ expedition.order_number }}</span>
                <Badge :variant="expedition.expedition_type === 'fleet' ? 'default' : 'secondary'">
                  {{ expedition.expedition_type === 'fleet' ? 'Own Fleet' : 'Vendor' }}
                </Badge>
              </CardTitle>
              <CardDescription>
                {{ expedition.description || 'No description provided' }}
              </CardDescription>
            </div>
            <div class="text-right">
              <p class="text-sm text-muted-foreground">Created by</p>
              <p class="font-medium text-foreground">{{ expedition.user?.name || 'Unknown' }}</p>
            </div>
          </div>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Information -->
            <div class="space-y-4">
              <h3 class="text-lg font-semibold text-foreground border-b pb-2">Basic Information</h3>
              
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">Input Date</label>
                  <p class="mt-1 text-sm text-foreground">{{ formatDate(expedition.input_date) }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">ETD (Estimated Time of Departure)</label>
                  <p class="mt-1 text-sm text-foreground">{{ formatDate(expedition.etd) }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">Origin</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.origin }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">Destination</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.destination }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">Distance</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.distance }} km</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">ETA (Estimated Time of Arrival)</label>
                  <p class="mt-1 text-sm text-foreground">{{ formatDate(expedition.eta) }}</p>
                </div>
              </div>
            </div>

            <!-- Route & Sector Information -->
            <div class="space-y-4">
              <h3 class="text-lg font-semibold text-foreground border-b pb-2">Route & Sector</h3>
              
              <div class="space-y-3">
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">Industry Sector</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.industry_sector?.name || 'Not specified' }}</p>
                  <p v-if="expedition.industry_sector?.description" class="mt-1 text-xs text-muted-foreground">
                    {{ expedition.industry_sector.description }}
                  </p>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-muted-foreground">Route</label>
                  <p class="mt-1 text-sm text-foreground">
                    <span class="font-bold">{{ expedition.route?.name || 'Not specified' }}</span>
                    <span class="text-xs text-muted-foreground"> - {{ expedition.route?.moda || 'Not specified' }}</span>
                  </p>
                  <p v-if="expedition.route?.description" class="mt-1 text-xs text-muted-foreground">
                    {{ expedition.route.description }}
                  </p>
                </div>
                <div v-if="expedition.route?.ratio_cost">
                  <label class="block text-sm font-medium text-muted-foreground">Route Ratio Cost</label>
                  <p class="mt-1 text-sm text-foreground">Rp.{{ Number(expedition.route.ratio_cost).toLocaleString('id-ID') }}</p>
                </div>
                
                <div v-if="expedition.detail_route">
                  <label class="block text-sm font-medium text-muted-foreground">Detail Route</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.detail_route }}</p>
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Customer Information -->
      <!-- Note: Ensure backend loads customer relationship with: ->with(['customer', 'industry_sector', 'route', 'vendor', 'fleet', 'driver']) -->
      <Card v-if="expedition.customer">
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="user" class="h-5 w-5 text-indigo-600" />
            <span>Customer Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Customer Info -->
            <div class="space-y-4">
              <h4 class="text-sm font-semibold text-foreground border-b pb-2">Basic Information</h4>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Customer Name</label>
                <p class="mt-1 text-sm text-foreground">
                  <Link 
                    :href="route('customers.show', expedition.customer.id)" 
                    class="text-primary hover:underline transition-colors font-medium"
                  >
                    {{ expedition.customer.name }}
                  </Link>
                </p>
              </div>
              <div v-if="expedition.customer.npwp">
                <label class="block text-sm font-medium text-muted-foreground">NPWP</label>
                <p class="mt-1 text-sm text-foreground font-mono">{{ expedition.customer.npwp }}</p>
              </div>
            </div>

            <!-- Contact Information -->
            <div class="space-y-4">
              <h4 class="text-sm font-semibold text-foreground border-b pb-2">Contact Information</h4>
              <div v-if="expedition.customer.address">
                <label class="block text-sm font-medium text-muted-foreground">Address</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.customer.address }}</p>
              </div>
              <div v-if="expedition.customer.phone">
                <label class="block text-sm font-medium text-muted-foreground">Phone</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.customer.phone }}</p>
              </div>
              <div v-if="expedition.customer.email">
                <label class="block text-sm font-medium text-muted-foreground">Email</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.customer.email }}</p>
              </div>
            </div>

            <!-- PIC Information -->
            <div class="space-y-4 md:col-span-2">
              <h4 class="text-sm font-semibold text-foreground border-b pb-2">Person in Charge (PIC)</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div v-if="expedition.customer.pic_name">
                  <label class="block text-sm font-medium text-muted-foreground">PIC Name</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.customer.pic_name }}</p>
                </div>
                <div v-if="expedition.customer.pic_phone">
                  <label class="block text-sm font-medium text-muted-foreground">PIC Phone</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.customer.pic_phone }}</p>
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Consignee Information -->
      <Card v-if="expedition.consignee">
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="building" class="h-5 w-5 text-purple-600" />
            <span>Consignee Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Consignee Info -->
            <div class="space-y-4">
              <h4 class="text-sm font-semibold text-foreground border-b pb-2">Basic Information</h4>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Company Name</label>
                <p class="mt-1 text-sm text-foreground">
                  <Link 
                    :href="route('consignees.show', expedition.consignee.id)" 
                    class="text-primary hover:underline transition-colors font-medium"
                  >
                    {{ expedition.consignee.company }}
                  </Link>
                </p>
              </div>
            </div>

            <!-- Contact Information -->
            <div class="space-y-4">
              <h4 class="text-sm font-semibold text-foreground border-b pb-2">Contact Information</h4>
              <div v-if="expedition.consignee.address">
                <label class="block text-sm font-medium text-muted-foreground">Address</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.consignee.address }}</p>
              </div>
              <div v-if="expedition.consignee.phone">
                <label class="block text-sm font-medium text-muted-foreground">Phone</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.consignee.phone }}</p>
              </div>
              <div v-if="expedition.consignee.email">
                <label class="block text-sm font-medium text-muted-foreground">Email</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.consignee.email }}</p>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Transportation Details -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="car" class="h-5 w-5 text-green-600" />
            <span>Transportation Details</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div v-if="expedition.expedition_type === 'vendor'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Vendor Company</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.vendor?.company || 'Not specified' }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Vendor Address</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.vendor?.address || 'Not specified' }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Vendor City</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.vendor?.city || 'Not specified' }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">PIC</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.vendor?.pic || 'Not specified' }}</p>
              </div>
            </div>
          </div>
          
          <div v-else-if="expedition.expedition_type === 'fleet'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Fleet Plate Number</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.fleet?.plate_number || 'Not specified' }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Fleet Type</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.fleet?.fleet_type?.name || 'Not specified' }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Driver</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.driver?.name || 'Not specified' }}</p>
              </div>
              <div v-if="expedition.driver?.phone">
                <label class="block text-sm font-medium text-muted-foreground">Driver Phone</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.driver.phone }}</p>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Cost Information -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="trending-up" class="h-5 w-5 text-yellow-600" />
            <span>Cost Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div v-if="expedition.expedition_type === 'vendor'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
              <div class="bg-blue-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-blue-700">Sales Amount</label>
                <p class="mt-1 text-lg font-bold text-blue-900">{{ formatCurrency(expedition.sales_amount || 0) }}</p>
              </div>
              <div class="bg-red-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-red-700">Tax Amount</label>
                <p class="mt-1 text-lg font-bold text-red-900">{{ formatCurrency(getTaxAmount(expedition)) }}</p>
                <p class="text-xs text-red-600">{{ expedition.tax_percentage || 11 }}%</p>
              </div>
              <div class="bg-green-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-green-700">Total Cost</label>
                <p class="mt-1 text-lg font-bold text-green-900">{{ formatCurrency(getTotalVendorCost(expedition)) }}</p>
              </div>
              <div class="bg-purple-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-purple-700">Profit</label>
                <p class="mt-1 text-lg font-bold" :class="getProfitColor(expedition)">
                  {{ formatCurrency(getSalesAmount(expedition) - getTotalVendorCost(expedition)) }}
                  <span class="text-sm ml-1">
                    ({{ getProfitPercentage(expedition) }})
                  </span>
                </p>
              </div>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Origin Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.origin_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Freight Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.freight_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Destination Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.destination_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Insurance Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.insurance_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Other Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.other_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Sales Percentage</label>
                <p class="mt-1 text-sm text-foreground">{{ expedition.sales_percentage || 0 }}%</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Sales Total</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.sales_total || 0) }}</p>
              </div>
            </div>
            
            <!-- Custom Other Costs Section -->
            <div v-if="expedition.other_costs && expedition.other_costs.length > 0" class="mt-6">
              <div class="bg-gray-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-gray-600 mb-3 flex items-center">
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                  </svg>
                  Additional Costs
                </h4>
                <div class="space-y-1">
                  <div v-for="cost in expedition.other_costs" :key="cost.id" class="flex justify-between items-center py-1.5">
                    <div class="flex-1">
                      <span class="text-sm text-gray-800">{{ cost.name }}</span>
                      <span v-if="cost.description" class="text-xs text-gray-500 ml-2">• {{ cost.description }}</span>
                    </div>
                    <span class="text-sm font-medium text-gray-700">{{ formatCurrency(cost.amount) }}</span>
                  </div>
                  <div class="border-t border-gray-200 pt-2 mt-2">
                    <div class="flex justify-between items-center">
                      <span class="text-sm font-semibold text-gray-700">Total</span>
                      <span class="text-sm font-semibold text-gray-900">{{ formatCurrency(getTotalCustomOtherCosts(expedition)) }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <div v-else-if="expedition.expedition_type === 'fleet' && expedition.fleet_costs" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
              <div class="bg-blue-50 p-4 rounded-lg">
                <label class="block text-sm font-bold text-blue-700">Sales Amount</label>
                <p class="mt-1 text-lg font-bold text-blue-900">{{ formatCurrency(expedition.fleet_costs.sales_amount || 0) }}</p>
              </div>
              <div class="bg-red-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-red-700">Tax Amount</label>
                <p class="mt-1 text-lg font-bold text-red-900">{{ formatCurrency(getTaxAmount(expedition)) }}</p>
                <p class="text-xs text-red-600">{{ expedition.fleet_costs?.tax_percentage || 11 }}%</p>
              </div>
              <div class="bg-green-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-green-700">Total Cost</label>
                <p class="mt-1 text-lg font-bold text-green-900">{{ formatCurrency(expedition.fleet_costs.total_cost || 0) }}</p>
              </div>
              <div class="bg-purple-50 p-4 rounded-lg">
                <label class="block text-sm font-medium text-purple-700">Profit</label>
                <p class="mt-1 text-lg font-bold" :class="getProfitColor(expedition)">
                  {{ formatCurrency(getSalesAmount(expedition) - getTotalCost(expedition)) }}
                  <span class="text-sm ml-1">
                    ({{ getProfitPercentage(expedition) }})
                  </span>
                </p>
              </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Transportation Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.transportation_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Fuel Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.fuel_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Tolling Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.tolling_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Port Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.port_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Insurance Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.insurance_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Driver Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.driver_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Deposit Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.deposit_cost || 0) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-muted-foreground">Other Cost</label>
                <p class="mt-1 text-sm text-foreground">{{ formatCurrency(expedition.fleet_costs.other_cost || 0) }}</p>
              </div>
              <div v-if="expedition.fleet_costs.deposit_date">
                <label class="block text-sm font-medium text-muted-foreground">Deposit Date</label>
                <p class="mt-1 text-sm text-foreground">{{ formatDate(expedition.fleet_costs.deposit_date) }}</p>
              </div>
            </div>
            
            <!-- Custom Other Costs Section -->
            <div v-if="expedition.other_costs && expedition.other_costs.length > 0" class="mt-6">
              <div class="bg-gray-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-gray-600 mb-3 flex items-center">
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                  </svg>
                  Additional Costs
                </h4>
                <div class="space-y-1">
                  <div v-for="cost in expedition.other_costs" :key="cost.id" class="flex justify-between items-center py-1.5">
                    <div class="flex-1">
                      <span class="text-sm text-gray-800">{{ cost.name }}</span>
                      <span v-if="cost.description" class="text-xs text-gray-500 ml-2">• {{ cost.description }}</span>
                    </div>
                    <span class="text-sm font-medium text-gray-700">{{ formatCurrency(cost.amount) }}</span>
                  </div>
                  <div class="border-t border-gray-200 pt-2 mt-2">
                    <div class="flex justify-between items-center">
                      <span class="text-sm font-semibold text-gray-700">Total</span>
                      <span class="text-sm font-semibold text-gray-900">{{ formatCurrency(getTotalCustomOtherCosts(expedition)) }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <div v-else class="text-center py-8 text-gray-500">
            <Icon name="alert-circle" class="h-12 w-12 mx-auto text-gray-400 mb-4" />
            <p>No cost information available for this expedition.</p>
          </div>
        </CardContent>
      </Card>

      <!-- Charges Information - Only show when expedition status is cancelled -->
      <Card v-if="expedition.status === 'cancelled'">
        <CardHeader>
          <div class="flex items-center justify-between">
            <CardTitle class="flex items-center space-x-2">
              <Icon name="credit-card" class="h-5 w-5 text-red-600" />
              <span>Additional Charges</span>
            </CardTitle>
            <Button 
              v-if="!hasExistingCharge" 
              @click="showAddChargeModal = true" 
              size="sm" 
              class="bg-red-600 hover:bg-red-700 text-white"
            >
              <Icon name="plus" class="h-4 w-4 mr-2" />
              Add Charge
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="expedition.charges && expedition.charges.length > 0" class="space-y-4">
            <div v-for="charge in expedition.charges" :key="charge.id" class="border border-gray-200 rounded-lg p-4">
              <div class="flex items-center justify-between">
                <div class="flex-1">
                  <p class="font-medium text-gray-900">{{ charge.description }}</p>
                  <p class="text-sm text-gray-500 mt-1">{{ formatDate(charge.created_at) }}</p>
                </div>
                <div class="flex items-center space-x-4">
                  <span class="text-lg font-semibold text-red-600">{{ formatCurrency(parseFloat(charge.amount)) }}</span>
                  <div class="flex space-x-2">
                    <Button @click="editCharge(charge)" variant="outline" size="sm">
                      <Icon name="edit" class="h-4 w-4" />
                    </Button>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div v-else class="text-center py-8 text-gray-500">
            <Icon name="credit-card" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
            <p class="text-lg font-medium">No additional charges</p>
            <p class="text-sm">Add charges for penalties, fees, or other costs</p>
          </div>
        </CardContent>
      </Card>

      <!-- Documents Section -->
      <Card>
        <CardHeader>
          <div class="flex items-center justify-between">
            <CardTitle class="flex items-center space-x-2">
              <Icon name="file-text" class="h-5 w-5 text-blue-600" />
              <span>Documents</span>
            </CardTitle>
            <Button @click="showUploadModal = true" size="sm" class="bg-blue-600 hover:bg-blue-700 text-white">
              <Icon name="upload" class="h-4 w-4 mr-2" />
              Upload Document
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="expedition.documents && expedition.documents.length > 0" class="space-y-4">
            <div v-for="document in expedition.documents" :key="document.id" class="border border-gray-200 rounded-lg p-4">
              <div class="flex items-center justify-between">
                <div class="flex-1">
                  <p class="font-medium text-gray-900">{{ document.title }}</p>
                  <p v-if="document.description" class="text-sm text-gray-500 mt-1">{{ document.description }}</p>
                  <p class="text-sm text-gray-500 mt-1">{{ formatDate(document.created_at) }}</p>
                </div>
                <div class="flex items-center space-x-2">
                  <Button @click="downloadDocument(document)" variant="outline" size="sm">
                    <Icon name="download" class="h-4 w-4 mr-2" />
                    Download
                  </Button>
                  <Button @click="deleteDocument(document.id)" variant="outline" size="sm" class="text-red-600 hover:text-red-700">
                    <Icon name="trash" class="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </div>
          </div>
          <div v-else class="text-center py-8 text-gray-500">
            <Icon name="file-text" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
            <p class="text-lg font-medium">No documents uploaded</p>
            <p class="text-sm">Upload documents related to this expedition</p>
          </div>
        </CardContent>
      </Card>

      <!-- Goods Information -->
      <Card v-if="expedition.expedition_goods">
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="package" class="h-5 w-5 text-green-600" />
            <span>Goods Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-6">
            <!-- Goods Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-4">
                <h4 class="text-sm font-semibold text-foreground border-b pb-2">Goods Summary</h4>
                <div class="grid grid-cols-2 gap-4">
                  <div v-if="expedition.expedition_goods.total_goods">
                    <label class="block text-sm font-medium text-muted-foreground">Total Goods</label>
                    <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.total_goods }}</p>
                  </div>
                  <div v-if="expedition.expedition_goods.gross_weight">
                    <label class="block text-sm font-medium text-muted-foreground">Gross Weight</label>
                    <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.gross_weight }} kg</p>
                  </div>
                  <div v-if="expedition.expedition_goods.dimension_total">
                    <label class="block text-sm font-medium text-muted-foreground">Dimension Total</label>
                    <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.dimension_total }} m³</p>
                  </div>
                  <div v-if="expedition.expedition_goods.packaging">
                    <label class="block text-sm font-medium text-muted-foreground">Packaging</label>
                    <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.packaging }}</p>
                  </div>
                </div>
                <div v-if="expedition.expedition_goods.good_description">
                  <label class="block text-sm font-medium text-muted-foreground">Goods Description</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.good_description }}</p>
                </div>
                <div v-if="expedition.expedition_goods.special_instruction">
                  <label class="block text-sm font-medium text-muted-foreground">Special Instructions</label>
                  <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.special_instruction }}</p>
                </div>
              </div>
              
              <div class="space-y-4">
                <h4 class="text-sm font-semibold text-foreground border-b pb-2">Additional Details</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <!-- Dispatch Section -->
                  <div class="space-y-2">
                    <h5 class="text-sm font-medium text-gray-800">Dispatch</h5>
                    <div v-if="expedition.expedition_goods.date_dispatch">
                      <label class="block text-xs font-medium text-gray-700">Date</label>
                      <p class="mt-1 text-sm text-foreground">{{ formatDate(expedition.expedition_goods.date_dispatch) }}</p>
                    </div>
                    <div v-if="expedition.expedition_goods.remark_dispatch">
                      <label class="block text-xs font-medium text-gray-700">Remarks</label>
                      <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.remark_dispatch }}</p>
                    </div>
                  </div>
                  
                  <!-- Receive Section -->
                  <div class="space-y-2">
                    <h5 class="text-sm font-medium text-gray-800">Receive</h5>
                    <div v-if="expedition.expedition_goods.date_receive">
                      <label class="block text-xs font-medium text-gray-700">Date</label>
                      <p class="mt-1 text-sm text-foreground">{{ formatDate(expedition.expedition_goods.date_receive) }}</p>
                    </div>
                    <div v-if="expedition.expedition_goods.remark_receive">
                      <label class="block text-xs font-medium text-gray-700">Remarks</label>
                      <p class="mt-1 text-sm text-foreground">{{ expedition.expedition_goods.remark_receive }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Dispatch & Receive Dates moved into Additional Details sections above -->
            
            <!-- Individual Goods Details -->
            <div v-if="expedition.expedition_goods.good_details && expedition.expedition_goods.good_details.length > 0">
              <h4 class="text-sm font-semibold text-foreground border-b pb-2 mb-4">Individual Goods Details</h4>
              <div class="overflow-x-auto">
                <table class="w-full border border-gray-200 rounded-lg">
                  <thead class="bg-gray-50">
                    <tr>
                      <th class="text-left font-semibold text-gray-700 p-3 border-b">Name</th>
                      <th class="text-left font-semibold text-gray-700 p-3 border-b">Quantity</th>
                      <th class="text-left font-semibold text-gray-700 p-3 border-b">Unit</th>
                      <th class="text-left font-semibold text-gray-700 p-3 border-b">Dimensions (L×W×H cm)</th>
                      <th class="text-left font-semibold text-gray-700 p-3 border-b">Volume</th>
                      <th class="text-left font-semibold text-gray-700 p-3 border-b">Remarks</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="good in expedition.expedition_goods.good_details" :key="good.id" class="border-b border-gray-100 hover:bg-gray-50">
                      <td class="p-3">{{ good.name }}</td>
                      <td class="p-3">{{ good.quantity }}</td>
                      <td class="p-3">{{ good.unit }}</td>
                      <td class="p-3">{{ good.length && good.width && good.height ? `${good.length} × ${good.width} × ${good.height}` : '-' }}</td>
                      <td class="p-3">{{ displayVolume(good) }} {{ good.unit }}</td>
                      <td class="p-3">{{ good.remark || '-' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="flex items-center justify-between">
                  <div class="text-sm text-blue-800"><span class="font-medium">Total Volume:</span></div>
                  <div class="text-sm font-semibold text-blue-900">{{ totalVolumeDisplay }} m³</div>
                </div>
              </div>
            </div>
            
            <!-- No Goods Message -->
            <div v-else-if="!expedition.expedition_goods.good_details || expedition.expedition_goods.good_details.length === 0" class="text-center py-8 text-gray-500">
              <Icon name="package" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
              <p class="text-lg font-medium">No individual goods details</p>
              <p class="text-sm">Goods summary information is available but no individual items have been added yet.</p>
            </div>
          </div>
        </CardContent>
      </Card>
      
      <!-- No Goods Message -->
      <Card v-else>
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="package" class="h-5 w-5 text-gray-400" />
            <span>Goods Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="text-center py-8 text-gray-500">
            <Icon name="package" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
            <p class="text-lg font-medium">No goods information available</p>
            <p class="text-sm">This expedition doesn't have any goods data yet.</p>
            <div class="mt-4">
              <Button as-child variant="outline">
                <Link :href="route('expeditions.goods.create', expedition.id)">
                  <Icon name="plus" class="h-4 w-4 mr-2" />
                  Add Goods
                </Link>
              </Button>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Description -->
      <Card v-if="getCostDescription(expedition)">
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="file-text" class="h-5 w-5 text-gray-600" />
            <span>Additional Description</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <p class="text-gray-700 whitespace-pre-wrap">{{ getCostDescription(expedition) }}</p>
        </CardContent>
      </Card>

      <!-- Timestamps -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="clock" class="h-5 w-5 text-gray-600" />
            <span>Timestamps</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Created At</label>
              <p class="mt-1 text-sm text-gray-900">{{ formatDateTime(expedition.created_at) }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Last Updated</label>
              <p class="mt-1 text-sm text-gray-900">{{ formatDateTime(expedition.updated_at) }}</p>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Add/Edit Charge Modal -->
      <div v-if="showAddChargeModal || showEditChargeModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
          <h3 class="text-lg font-semibold mb-4">
            {{ showAddChargeModal ? 'Add New Charge' : 'Edit Charge' }}
          </h3>
          
          <form @submit.prevent="submitCharge">
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <input
                  v-model="chargeForm.description"
                  type="text"
                  required
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  placeholder="Enter charge description"
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount</label>
                <input
                  v-model="chargeForm.amount"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  placeholder="0.00"
                />
              </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
              <Button @click="closeChargeModal" type="button" variant="outline">
                Cancel
              </Button>
              <Button type="submit" :disabled="isSubmittingCharge" class="bg-red-600 hover:bg-red-700 text-white">
                {{ isSubmittingCharge ? 'Saving...' : (showAddChargeModal ? 'Add Charge' : 'Update Charge') }}
              </Button>
            </div>
          </form>
        </div>
      </div>

      <!-- Document Upload Modal -->
      <div v-if="showUploadModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
          <h3 class="text-lg font-semibold mb-4">Upload Document</h3>
          
          <form @submit.prevent="submitDocument" enctype="multipart/form-data">
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Document Title</label>
                <input
                  v-model="documentForm.title"
                  type="text"
                  required
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  placeholder="Enter document title"
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Description (Optional)</label>
                <textarea
                  v-model="documentForm.description"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  rows="3"
                  placeholder="Enter document description"
                ></textarea>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Select File</label>
                <input
                  ref="fileInput"
                  type="file"
                  required
                  accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  @change="handleFileSelect"
                />
                <p class="text-xs text-gray-500 mt-1">Supported formats: PDF, DOC, DOCX, JPG, PNG, TXT</p>
              </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
              <Button @click="closeUploadModal" type="button" variant="outline">
                Cancel
              </Button>
              <Button type="submit" :disabled="isSubmittingDocument" class="bg-blue-600 hover:bg-blue-700 text-white">
                {{ isSubmittingDocument ? 'Uploading...' : 'Upload Document' }}
              </Button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'
import Card from '@/components/ui/card/Card.vue'
import CardContent from '@/components/ui/card/CardContent.vue'
import CardDescription from '@/components/ui/card/CardDescription.vue'
import CardHeader from '@/components/ui/card/CardHeader.vue'
import CardTitle from '@/components/ui/card/CardTitle.vue'
import Badge from '@/components/ui/badge/Badge.vue'

interface User {
  id: number
  name: string
}

interface IndustrySector {
  id: number
  name: string
  description: string
}

interface Vendor {
  id: number
  company: string
  address: string
  city: string
  pic: string
  title_pic: string
  phone: string
  moda: string
  fleet: string
  area_service_coverage: string
}

interface Driver {
  id: number
  name: string
  phone?: string
  email?: string
}

interface FleetType {
  id: number
  name: string
}

interface Fleet {
  id: number
  plate_number: string
  fleet_type_id: number
  fleet_type?: FleetType
}

interface ExpeditionCostFleet {
  id: number
  sales_amount?: number
  total_cost?: number
  transportation_cost?: number
  fuel_cost?: number
  tolling_cost?: number
  port_cost?: number
  insurance_cost?: number
  driver_cost?: number
  deposit_cost?: number
  other_cost?: number
  deposit_date?: string
  description?: string
  tax_percentage?: number
}

interface ExpeditionCostVendor {
  id: number
  sales_amount?: number
  total_cost?: number
  vendor_cost?: number
  deposit_cost?: number
  other_cost?: number
  deposit_date?: string
  description?: string
  tax_percentage?: number
}

interface Charge {
  id: number
  expedition_id: number
  amount: string
  description: string
  created_at: string
  updated_at: string
}

interface ExpeditionDocument {
  id: number
  expedition_id: number
  title: string
  description?: string
  path: string
  created_at: string
  updated_at: string
}

interface OtherCost {
  id: number
  expedition_id: number
  name: string
  amount: number
  description?: string
  created_at: string
  updated_at: string
}

interface Expedition {
  id: number
  order_number: string
  input_date: string
  etd: string
  origin: string
  destination: string
  distance: number
  description?: string
  industry_sector_id: number
  route_id: number
  detail_route?: string
  expedition_type: 'vendor' | 'fleet'
  vendor_id?: number
  fleet_id?: number
  driver_id?: number
  eta: string
  user_id: number
  status: 'pending' | 'in_progress' | 'completed' | 'cancelled' | 'on_hold'
  created_at: string
  updated_at: string
  user?: User
  industry_sector?: IndustrySector
  route?: { id: number; name: string; description?: string; ratio_cost?: number; moda?: string }
  vendor?: Vendor
  fleet?: Fleet
  driver?: Driver
  // Cost relationships
  fleet_costs?: ExpeditionCostFleet
  vendor_costs?: ExpeditionCostVendor
  charges?: Charge[]
  documents?: ExpeditionDocument[]
  other_costs?: OtherCost[]
  // Accessor methods from the Expedition model
  sales_amount?: number
  total_cost?: number
  // Goods relationship
  expedition_goods?: { 
    id: number; 
    remark_dispatch?: string; 
    remark_receive?: string; 
    date_dispatch?: string; 
    date_receive?: string;
    total_goods?: number;
    gross_weight?: number;
    dimension_total?: number;
    packaging?: string;
    good_description?: string;
    special_instruction?: string;
    good_details?: {
      id: number;
      name: string;
      quantity: string;
      unit: string;
      length?: string | number;
      width?: string | number;
      height?: string | number;
      remark?: string;
    }[];
  }
  customer?: {
    id: number
    name: string
    address?: string
    phone?: string
    email?: string
    npwp?: string
    pic_name?: string
    pic_phone?: string
  }
  consignee?: {
    id: number
    company: string
    address?: string
    phone?: string
    email?: string
  }
}

interface Props {
  expedition: Expedition
}

const props = defineProps<Props>()

// Charge management
const showAddChargeModal = ref(false)
const showEditChargeModal = ref(false)
const isSubmittingCharge = ref(false)
const editingCharge = ref<Charge | null>(null)

const chargeForm = ref({
  description: '',
  amount: ''
})

// Check if there's already an existing charge (only 1 charge allowed)
const hasExistingCharge = computed(() => {
  return props.expedition.charges && props.expedition.charges.length > 0
})

// Document management
const showUploadModal = ref(false)
const isSubmittingDocument = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const selectedFile = ref<File | null>(null)

const documentForm = ref({
  title: '',
  description: ''
})

const displayVolume = (good: any) => {
  const ratio = props.expedition.route?.ratio_cost || 1
  const l = parseFloat(good.length) || 0
  const w = parseFloat(good.width) || 0
  const h = parseFloat(good.height) || 0
  if (!l || !w || !h) return '0.00'
  return ((l * w * h) / ratio).toFixed(2)
}

const totalVolumeDisplay = computed(() => {
  const details = (props.expedition as any)?.expedition_goods?.good_details || []
  if (!Array.isArray(details) || details.length === 0) return '0.00'
  const sum = details.reduce((acc: number, good: any) => {
    const v = parseFloat(displayVolume(good))
    return acc + (isNaN(v) ? 0 : v)
  }, 0)
  return sum.toFixed(2)
})

// Helper functions
const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const month = (date.getMonth() + 1).toString().padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

const formatDateTime = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const month = (date.getMonth() + 1).toString().padStart(2, '0')
  const year = date.getFullYear()
  const hours = date.getHours().toString().padStart(2, '0')
  const minutes = date.getMinutes().toString().padStart(2, '0')
  return `${day}/${month}/${year} ${hours}:${minutes}`
}

const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(amount)
}

const getSalesAmount = (expedition: Expedition) => {
  // Try to get sales amount from cost relationships first, then fallback to expedition
  if (expedition.expedition_type === 'vendor' && expedition.vendor_costs?.sales_amount) {
    return expedition.vendor_costs.sales_amount
  } else if (expedition.expedition_type === 'fleet' && expedition.fleet_costs?.sales_amount) {
    return expedition.fleet_costs.sales_amount
  }
  // Fallback to expedition sales_amount
  return expedition.sales_amount || 0
}

const getTotalCost = (expedition: Expedition) => {
  if (expedition.expedition_type === 'vendor') {
    return calculateVendorTotalCost(expedition)
  } else if (expedition.expedition_type === 'fleet') {
    return calculateFleetTotalCost(expedition)
  }
  return expedition.total_cost || 0
}

// Calculate vendor total cost (new structure)
const calculateVendorTotalCost = (expedition: Expedition) => {
  if (expedition.expedition_type !== 'vendor') return 0
  
  const originCost = parseFloat(expedition.origin_cost?.toString() || '0')
  const freightCost = parseFloat(expedition.freight_cost?.toString() || '0')
  const destinationCost = parseFloat(expedition.destination_cost?.toString() || '0')
  const insuranceCost = parseFloat(expedition.insurance_cost?.toString() || '0')
  const otherCost = parseFloat(expedition.other_cost?.toString() || '0')
  const customOtherCosts = getTotalCustomOtherCosts(expedition)
  
  return originCost + freightCost + destinationCost + insuranceCost + otherCost + customOtherCosts
}

// Get total vendor cost (new structure)
const getTotalVendorCost = (expedition: Expedition) => {
  return calculateVendorTotalCost(expedition)
}

// Calculate fleet total cost
const calculateFleetTotalCost = (expedition: Expedition) => {
  if (expedition.expedition_type !== 'fleet') return 0
  
  const fleet_costs = expedition.fleet_costs
  if (fleet_costs) {
    const transportationCost = parseFloat(fleet_costs.transportation_cost?.toString() || '0')
    const fuelCost = parseFloat(fleet_costs.fuel_cost?.toString() || '0')
    const tollingCost = parseFloat(fleet_costs.tolling_cost?.toString() || '0')
    const portCost = parseFloat(fleet_costs.port_cost?.toString() || '0')
    const insuranceCost = parseFloat(fleet_costs.insurance_cost?.toString() || '0')
    const driverCost = parseFloat(fleet_costs.driver_cost?.toString() || '0')
    const depositCost = parseFloat(fleet_costs.deposit_cost?.toString() || '0')
    const otherCost = parseFloat(fleet_costs.other_cost?.toString() || '0')
    const customOtherCosts = getTotalCustomOtherCosts(expedition)
    const total = transportationCost + fuelCost + tollingCost + portCost + insuranceCost + driverCost + depositCost + otherCost + customOtherCosts
    
    return total
  }
  
  return expedition.total_cost || 0
}

// Calculate profit percentage
const getProfitPercentage = (expedition: Expedition) => {
  const salesAmount = getSalesAmount(expedition)
  const totalCost = getTotalCost(expedition)
  
  if (totalCost === 0) return salesAmount > 0 ? '+∞%' : '0%'
  
  const profit = salesAmount - totalCost
  const percentage = (profit / totalCost) * 100
  
  if (percentage >= 0) {
    return `+${percentage.toFixed(1)}%`
  } else {
    return `${percentage.toFixed(1)}%`
  }
}

// Get profit color class
const getProfitColor = (expedition: Expedition) => {
  const profit = getSalesAmount(expedition) - getTotalCost(expedition)
  return profit >= 0 ? 'text-green-600' : 'text-red-600'
}

// Get cost description
const getCostDescription = (expedition: Expedition) => {
  if (expedition.expedition_type === 'vendor' && expedition.vendor_costs?.description) {
    return expedition.vendor_costs.description
  } else if (expedition.expedition_type === 'fleet' && expedition.fleet_costs?.description) {
    return expedition.fleet_costs.description
  }
  return null
}

// Calculate total custom other costs
const getTotalCustomOtherCosts = (expedition: Expedition) => {
  if (!expedition.other_costs || expedition.other_costs.length === 0) return 0
  return expedition.other_costs.reduce((total, cost) => {
    return total + (cost.amount || 0)
  }, 0)
}

// Get current tax percentage from configuration
const getCurrentTaxPercentage = () => {
  const config = JSON.parse(localStorage.getItem('expedition_cost_config') || '{}')
  return config.tax_percentage || 11
}

// Calculate tax amount based on sales amount
const getTaxAmount = (expedition: Expedition) => {
  const salesAmount = getSalesAmount(expedition)
  const taxPercentage = expedition.tax_percentage || 11
  return (salesAmount * taxPercentage) / 100
}

// Charge management functions
const getTotalCharges = () => {
  if (!props.expedition.charges || props.expedition.charges.length === 0) return 0
  return props.expedition.charges.reduce((total, charge) => {
    return total + parseFloat(charge.amount)
  }, 0)
}

const editCharge = (charge: Charge) => {
  editingCharge.value = charge
  chargeForm.value = {
    description: charge.description,
    amount: charge.amount
  }
  showEditChargeModal.value = true
}


const submitCharge = () => {
  isSubmittingCharge.value = true
  
  if (showAddChargeModal.value) {
    router.post(route('expeditions.charges.add', props.expedition.id), chargeForm.value, {
      onFinish: () => {
        isSubmittingCharge.value = false
        closeChargeModal()
      }
    })
  } else if (showEditChargeModal.value && editingCharge.value) {
    router.put(route('expeditions.charges.update', { 
      expedition: props.expedition.id, 
      charge: editingCharge.value.id 
    }), chargeForm.value, {
      onFinish: () => {
        isSubmittingCharge.value = false
        closeChargeModal()
      }
    })
  }
}

const closeChargeModal = () => {
  showAddChargeModal.value = false
  showEditChargeModal.value = false
  editingCharge.value = null
  chargeForm.value = {
    description: '',
    amount: ''
  }
}

// Document management functions
const handleFileSelect = (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files && target.files[0]) {
    selectedFile.value = target.files[0]
  }
}

const submitDocument = () => {
  if (!selectedFile.value) return
  
  isSubmittingDocument.value = true
  
  const formData = new FormData()
  formData.append('title', documentForm.value.title)
  formData.append('description', documentForm.value.description || '')
  formData.append('document', selectedFile.value)
  
  router.post(route('expeditions.documents.store', props.expedition.id), formData, {
    onFinish: () => {
      isSubmittingDocument.value = false
      closeUploadModal()
    }
  })
}

const closeUploadModal = () => {
  showUploadModal.value = false
  documentForm.value = {
    title: '',
    description: ''
  }
  selectedFile.value = null
  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

const downloadDocument = (document: ExpeditionDocument) => {
  window.open(route('expeditions.documents.download', { 
    expedition: props.expedition.id, 
    document: document.id 
  }), '_blank')
}

const deleteDocument = (documentId: number) => {
  if (confirm('Are you sure you want to delete this document?')) {
    router.delete(route('expeditions.documents.delete', { 
      expedition: props.expedition.id, 
      document: documentId 
    }))
  }
}
</script>

<style scoped>
.whitespace-pre-wrap {
  white-space: pre-wrap;
}
</style>

<template>
  <AppLayout title="All Expeditions">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold text-foreground">All Expeditions</h1>
          <p class="text-muted-foreground">View and manage all transportation expeditions</p>
        </div>
        <div class="flex items-center space-x-3">
          <Button 
            @click="showConfigModal = true" 
            variant="outline" 
            size="sm" 
            class="bg-card hover:bg-muted border text-foreground hover:border-primary transition-all duration-200 shadow-sm"
          >
            <Icon name="settings" class="h-4 w-4 mr-2" />
            Cost Configuration
          </Button>
          <Button as-child variant="outline" size="sm" class="bg-card hover:bg-muted border text-foreground hover:border-primary transition-all duration-200 shadow-sm">
            <Link :href="route('expeditions.report')">
              <Icon name="table" class="h-4 w-4 mr-2" />
              Report Book
            </Link>
          </Button>
          <Button as-child class="bg-primary hover:bg-primary/90 text-primary-foreground">
            <Link :href="route('expeditions.create')">
              <Icon name="plus" class="h-4 w-4 mr-2" />
              New Expedition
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

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-card rounded-xl border p-4 shadow-sm hover:shadow-md transition-shadow">
          <div class="flex items-center">
            <div class="p-2 bg-blue-100 rounded-lg">
              <Icon name="truck" class="h-6 w-6 text-blue-600" />
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-muted-foreground">Total Expeditions</p>
              <p class="text-2xl font-bold text-foreground">{{ props.expeditions.length }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-card rounded-xl border p-4 shadow-sm hover:shadow-md transition-shadow">
          <div class="flex items-center">
            <div class="p-2 bg-green-100 rounded-lg">
              <Icon name="building" class="h-6 w-6 text-green-600" />
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-muted-foreground">Vendor : Own Fleet</p>
              <p class="text-2xl font-bold text-foreground">{{ getVendorCount() }} : {{ getFleetCount() }}</p>
            </div>
          </div>
        </div>
        
        
        <div class="bg-card rounded-xl border p-4 shadow-sm hover:shadow-md transition-shadow">
          <div class="flex items-center">
            <div class="p-2 bg-yellow-100 rounded-lg">
              <!-- Simple SVG icon as fallback -->
              <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-muted-foreground">Total Sales</p>
              <p class="text-2xl font-bold text-foreground">{{ formatCurrency(getTotalSales()) }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-card rounded-xl border p-4 shadow-sm hover:shadow-md transition-shadow">
          <div class="flex items-center">
            <div class="p-2 bg-red-100 rounded-lg">
              <Icon name="percent" class="h-6 w-6 text-red-600" />
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-muted-foreground">Total Tax</p>
              <p class="text-2xl font-bold text-foreground">{{ formatCurrency(getTotalTax()) }}</p>
            </div>
          </div>
        </div>

        <!-- Status Breakdown Card -->
        <div class="bg-card rounded-xl border p-4 shadow-sm hover:shadow-md transition-shadow">
          <div class="flex items-center">
            <div class="p-2 bg-purple-100 rounded-lg">
              <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-muted-foreground">Status Breakdown</p>
              <div class="flex items-center space-x-2 mt-1">
                <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full">{{ getStatusCount('pending') }}</span>
                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">{{ getStatusCount('in_progress') }}</span>
                <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">{{ getStatusCount('completed') }}</span>
                <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full">{{ getStatusCount('cancelled') }}</span>
                <span class="text-xs bg-gray-100 text-gray-800 px-2 py-1 rounded-full">{{ getStatusCount('on_hold') }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Search and Filters -->
      <div class="bg-card rounded-xl p-6">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
          <!-- Search -->
          <div class="lg:col-span-2">
            <label class="block text-sm font-medium text-muted-foreground mb-2">Search Expeditions</label>
          <div class="relative">
            <Icon name="search" class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
            <input
              v-model="searchQuery"
              type="text"
                placeholder="Search by order number, origin, destination..."
                class="w-full pl-10 pr-4 py-2.5 border rounded-lg bg-background text-foreground focus:ring-2 focus:ring-primary focus:border-primary transition-colors"
            />
          </div>
        </div>
        
          <!-- Expedition Type Filter -->
          <div>
            <label class="block text-sm font-medium text-muted-foreground mb-2">Expedition Type</label>
            <select
              v-model="filterType"
              class="w-full px-3 py-2.5 border rounded-lg bg-background text-foreground focus:ring-2 focus:ring-primary focus:border-primary transition-colors"
            >
              <option value="">All Types</option>
              <option value="vendor">Vendor</option>
              <option value="fleet">Fleet</option>
            </select>
          </div>
          
          <!-- Status Filter -->
          <div>
            <label class="block text-sm font-medium text-muted-foreground mb-2">Status</label>
            <select
              v-model="filterStatus"
              class="w-full px-3 py-2.5 border rounded-lg bg-background text-foreground focus:ring-2 focus:ring-primary focus:border-primary transition-colors"
            >
              <option value="">All Status</option>
              <option value="pending">⏳ Pending</option>
              <option value="in_progress">🔄 In Progress</option>
              <option value="completed">✅ Completed</option>
              <option value="cancelled">❌ Cancelled</option>
              <option value="on_hold">⏸️ On Hold</option>
            </select>
          </div>
          
          <!-- Month/Year Filter -->
          <div>
            <label class="block text-sm font-medium text-muted-foreground mb-2">Travel Date</label>
            <input
              v-model="filterDate"
              type="month"
              class="w-full px-3 py-2.5 border rounded-lg bg-background text-foreground focus:ring-2 focus:ring-primary focus:border-primary transition-colors"
            />
          </div>
        </div>
      </div>

      <!-- Expeditions Table -->
      <div class="bg-card rounded-xl border shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-muted border-b">
              <tr>
                <th class="text-left font-semibold text-muted-foreground p-4">Order #</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Type</th>
                <th class="text-left font-semibold text-muted-foreground p-4">ETA & ETD</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Route</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Sector Industry</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Status</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Customer</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Consignee</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Sales</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Tax</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Cost</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Profit</th>
                <th class="text-left font-semibold text-muted-foreground p-4">Charges</th>
                <th class="text-left font-semibold text-muted-foreground p-4">
                  <div class="flex items-center gap-2">
                    <span>Goods</span>
                    <div class="relative group">
                      <Icon name="help-circle" class="h-4 w-4 text-muted-foreground cursor-help" />
                      <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-3 py-2 bg-popover text-popover-foreground text-xs rounded-lg opacity-0 group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap z-50">
                        Goods data is required to enable printing options
                        <div class="absolute top-full left-1/2 transform -translate-x-1/2 w-0 h-0 border-l-4 border-r-4 border-t-4 border-transparent"></div>
                      </div>
                    </div>
                  </div>
                </th>
                <th class="text-left font-semibold text-muted-foreground p-4">Actions</th>
                </tr>
              </thead>
              <tbody>
              <tr 
                v-for="expedition in paginatedExpeditions" 
                :key="expedition.id" 
                class="border-b hover:bg-muted/50 transition-colors"
                :class="expedition.expedition_type === 'vendor' ? 'bg-orange-50/30' : 'bg-blue-50/30'"
              >
                <td class="p-4">
                  <div class="font-semibold text-foreground">{{ expedition.order_number }}</div>
                  <div class="text-sm text-muted-foreground">{{ expedition.origin }} → {{ expedition.destination }}</div>
                </td>
                <td class="p-4">
                  <Badge 
                    :variant="expedition.expedition_type === 'fleet' ? 'default' : 'secondary'"
                    :class="expedition.expedition_type === 'vendor' ? 'bg-orange-100 text-orange-800 border-orange-200' : 'bg-blue-100 text-blue-800 border-blue-200'"
                  >
                      {{ expedition.expedition_type === 'fleet' ? 'Own Fleet' : 'Vendor' }}
                    </Badge>
                  </td>
                <td class="p-4">
                  <div class="text-sm text-muted-foreground">ETA: {{ formatDate(expedition.eta) }}</div>
                  <div class="text-sm text-muted-foreground">ETD: {{ formatDate(expedition.etd) }}</div>
                </td>
                <td class="p-4">
                  <div class="text-foreground">{{ expedition.route?.name || '-' }}</div>
                  <div class="text-sm text-muted-foreground">{{ expedition.route?.moda || '-' }}</div>
                  </td>
                  <td class="p-4">
                    <div class="text-foreground">{{ expedition.industry_sector?.name || '-' }}</div>
                    <div class="text-sm text-muted-foreground">{{ getIndustrySectorDescription(expedition) }}</div>
                  </td>
                    <td class="p-4">
                   <div class="relative">
                     <button
                       @click="toggleStatusDropdown(expedition.id)"
                       class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer transition-colors"
                       :class="getStatusBadgeClasses(expedition.status || 'pending')"
                     >
                       {{ formatStatus(expedition.status || 'pending') }}
                       <Icon name="arrow-down" class="ml-1 h-3 w-3" />
                     </button>
                     
                     <!-- Status Dropdown -->
                     <div
                       v-if="openStatusDropdown === expedition.id"
                       class="absolute z-50 mt-2 w-40 bg-popover border rounded-lg shadow-lg py-1"
                     >
                       <button
                         v-for="status in availableStatuses"
                         :key="status"
                         @click="updateExpeditionStatus(expedition.id, status)"
                         class="w-full text-left px-4 py-2 text-sm hover:bg-muted transition-colors"
                         :class="status === (expedition.status || 'pending') ? 'bg-primary/10 text-primary' : 'text-foreground'"
                       >
                         <span class="inline-flex items-center">
                           <span class="w-2 h-2 rounded-full mr-2" :class="getStatusDotClasses(status)"></span>
                           {{ formatStatus(status) }}
                         </span>
                       </button>
                     </div>
                   </div>
                 </td>
                <td class="p-4">
                  <div class="text-foreground">
                    <Link 
                      v-if="expedition.customer" 
                      :href="route('customers.show', expedition.customer.id)" 
                      class="text-primary hover:underline transition-colors"
                    >
                      {{ expedition.customer.name }}
                    </Link>
                    <span v-else>-</span>
                  </div>
                </td>
                <td class="p-4">
                  <div class="text-foreground">
                    <Link 
                      v-if="expedition.consignee" 
                      :href="route('consignees.show', expedition.consignee.id)" 
                      class="text-primary hover:underline transition-colors"
                    >
                      {{ expedition.consignee.company }}
                    </Link>
                    <span v-else>-</span>
                  </div>
                </td>
                <td class="p-4">
                  <div class="text-foreground font-medium">
                    {{ formatCurrency(getSalesAmount(expedition)) }}
                      </div>
                </td>
                <td class="p-4">
                  <div class="text-foreground font-medium">
                    <div class="text-destructive">{{ formatCurrency(getTaxAmount(expedition)) }}</div>
                    <div class="text-xs text-muted-foreground">{{ expedition.expedition_type === 'fleet' ? expedition.fleet_costs?.tax_percentage || 11 : expedition.vendor_costs?.tax_percentage || 11 }}%</div>
                  </div>
                </td>
                <td class="p-4">
                  <div class="text-foreground font-medium">
                    {{ formatCurrency(getTotalCost(expedition)) }}
                    </div>
                  </td>
                <td class="p-4">
                  <div class="flex flex-col">
                    <span :class="[
                      'font-semibold',
                      getSalesAmount(expedition) - getTotalCost(expedition) >= 0 ? 'text-green-600' : 'text-destructive'
                    ]">
                      {{ formatCurrency(getSalesAmount(expedition) - getTotalCost(expedition)) }}
                    </span>
                    <span :class="[
                      'text-xs text-muted-foreground mt-1',
                      getSalesAmount(expedition) - getTotalCost(expedition) >= 0 
                        ? 'text-green-600' 
                        : 'text-destructive'
                    ]">
                      {{ getProfitPercentage(expedition) }}
                    </span>
                  </div>
                </td>
                <td class="p-4">
                  <div class="text-foreground font-medium">
                    <div v-if="expedition.charges && expedition.charges.length > 0" class="space-y-1">
                      <div class="text-destructive font-semibold">{{ formatCurrency(getTotalCharges(expedition)) }}</div>
                      <div class="text-xs text-muted-foreground">{{ expedition.charges.length }} charge(s)</div>
                    </div>
                    <div v-else class="text-muted-foreground">-</div>
                  </div>
                </td>
                <td class="p-4">
                  <!-- Goods Button - Green if exists, Red if not -->
                  <Button 
                    v-if="expedition.expedition_goods"
                    @click="viewGoods(expedition.id)"
                    variant="outline"
                    size="sm"
                    class="bg-green-100 text-green-700 border-green-300 hover:bg-green-200 hover:border-green-400 transition-all duration-200 dark:text-green-300"
                  >
                    <Icon name="package" class="h-4 w-4 mr-2" />
                    Goods
                  </Button>
                  <Button 
                    v-else
                    @click="createGoods(expedition.id)"
                    variant="outline"
                    size="sm"
                    class="bg-red-100 text-red-700 border-red-300 hover:bg-red-200 hover:border-red-400 transition-all duration-200 dark:text-red-300"
                  >
                    <Icon name="plus" class="h-4 w-4 mr-2" />
                    Create
                  </Button>
                  <div v-if="!expedition.expedition_goods" class="text-xs text-muted-foreground mt-1 text-center">
                    Print disabled
                  </div>
                  <div v-if="expedition.expedition_goods" class="text-xs text-green-600 mt-1 text-center dark:text-green-300">
                    Print enabled
                  </div>
                </td>
                <td class="p-4">
                    <DropdownMenu>
                      <DropdownMenuTrigger as-child>
                        <Button variant="outline" size="sm" class="hover:bg-muted" aria-label="Actions">
                          <!-- More actions icon -->
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                          </svg>
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent align="end" class="w-48 z-[60]">
                        <DropdownMenuLabel>Actions</DropdownMenuLabel>
                        <DropdownMenuGroup>
                          <DropdownMenuItem as-child>
                            <Link :href="route('expeditions.show', expedition.id)" class="flex items-center">
                              <Icon name="eye" class="mr-2 h-4 w-4" /> View
                            </Link>
                          </DropdownMenuItem>
                          <DropdownMenuItem as-child>
                            <Link :href="route('expeditions.edit', expedition.id)" class="flex items-center">
                              <Icon name="edit" class="mr-2 h-4 w-4" /> Edit
                            </Link>
                          </DropdownMenuItem>
                          <DropdownMenuSeparator />
                          <DropdownMenuLabel>Print Options</DropdownMenuLabel>
                          <DropdownMenuLabel v-if="!expedition.expedition_goods" class="text-xs text-muted-foreground font-normal px-2 py-1">
                            Goods must be added first to enable printing
                          </DropdownMenuLabel>
                          <DropdownMenuItem 
                            @click="printShippingInstruction(expedition)"
                            :disabled="!expedition.expedition_goods"
                            class="flex items-center"
                            :class="{ 'opacity-50 cursor-not-allowed text-muted-foreground': !expedition.expedition_goods }"
                          >
                            <!-- Shipping Instruction icon -->
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <span>Shipping Instruction</span>
                            <DropdownMenuShortcut v-if="!expedition.expedition_goods" class="text-xs text-muted-foreground">
                              Add goods first
                            </DropdownMenuShortcut>
                          </DropdownMenuItem>
                          <DropdownMenuItem 
                            @click="printConsignmentNote(expedition)"
                            :disabled="!expedition.expedition_goods"
                            class="flex items-center"
                            :class="{ 'opacity-50 cursor-not-allowed text-muted-foreground': !expedition.expedition_goods }"
                          >
                            <!-- Consignment Note icon -->
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                            </svg>
                            <span>Consignment Note</span>
                            <DropdownMenuShortcut v-if="!expedition.expedition_goods" class="text-xs text-muted-foreground">
                              Add goods first
                            </DropdownMenuShortcut>
                          </DropdownMenuItem>

                          <DropdownMenuItem 
                            @click="printDispatchReceive(expedition)"
                            :disabled="!expedition.expedition_goods"
                            class="flex items-center"
                            :class="{ 'opacity-50 cursor-not-allowed text-muted-foreground': !expedition.expedition_goods }"
                          >
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18"></path>
                            </svg>
                            <span>Dispatch/Receive</span>
                            <DropdownMenuShortcut v-if="!expedition.expedition_goods" class="text-xs text-gray-400">
                              Add goods first
                            </DropdownMenuShortcut>
                          </DropdownMenuItem>

                          <DropdownMenuSeparator />
                          <DropdownMenuItem @click="deleteExpedition(expedition)" class="text-red-600 focus:text-red-700">
                            <Icon name="trash" class="mr-2 h-4 w-4" /> Delete
                            <DropdownMenuShortcut>Del</DropdownMenuShortcut>
                          </DropdownMenuItem>
                        </DropdownMenuGroup>
                      </DropdownMenuContent>
                    </DropdownMenu>
                </td>
              </tr>
              <tr v-if="paginatedExpeditions.length === 0">
                <td colspan="11" class="p-8 text-center text-gray-500">
                  <Icon name="search" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
                  <p class="text-lg font-medium">No expeditions found</p>
                  <p class="text-sm">Try adjusting your search criteria or create your first expedition.</p>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

        <!-- Load More Button -->
        <div v-if="hasMoreExpeditions" class="p-4 border-t border-gray-200 text-center">
          <Button 
            @click="loadMore" 
            variant="outline" 
            :disabled="isLoadingMore"
            class="hover:bg-gray-50"
          >
            <!-- Loading spinner icon -->
            <svg v-if="isLoadingMore" class="mr-2 h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            {{ isLoadingMore ? 'Loading...' : 'Load More Expeditions' }}
          </Button>
        </div>
      </div>
    </div>

    <!-- Cost Configuration Modal -->
    <div v-if="showConfigModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-card rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.stop>
        <div @click="showConfigModal = false" class="absolute inset-0 -z-10"></div>
        <div class="sticky top-0 bg-card border-b px-6 py-4 rounded-t-xl">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-foreground">Cost Configuration</h3>
            <button 
              @click="showConfigModal = false" 
              class="text-muted-foreground hover:text-foreground p-1 rounded-full hover:bg-muted transition-colors"
            >
              <!-- Close/X icon -->
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
        </div>
        
        <div class="p-6">
        <div class="space-y-6">
          <!-- Fuel Cost Configuration -->
          <div class="border rounded-lg p-4 bg-muted/30">
            <h4 class="text-md font-medium text-foreground mb-4 flex items-center">
              <Icon name="zap" class="h-5 w-5 mr-2 text-blue-600" />
              Fuel Cost Configuration
            </h4>
            <div>
              <label for="fuel_price_per_liter" class="block text-sm font-medium text-muted-foreground mb-2">
                Solar Price per Liter (Rp)
              </label>
              <input
                id="fuel_price_per_liter"
                v-model="configForm.fuel_price_per_liter"
                type="number"
                min="0"
                step="100"
                class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-primary focus:border-primary bg-background text-foreground"
                placeholder="Enter price per liter"
              />
            </div>
            <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg dark:bg-blue-900/30 dark:border-blue-900/50">
              <p class="text-sm text-blue-800 dark:text-blue-300">
                <strong>Formula:</strong> Fuel Cost = Distance ÷ 8 × Solar Price per Liter
              </p>
            </div>
          </div>

          <!-- Driver Cost Configuration -->
          <div class="border rounded-lg p-4 bg-muted/30">
            <h4 class="text-md font-medium text-foreground mb-4 flex items-center">
              <Icon name="user" class="h-5 w-5 mr-2 text-green-600" />
              Driver Cost Configuration
            </h4>
            
            <!-- Driver Cost Type Switch -->
            <div class="mb-4">
              <label class="block text-sm font-medium text-muted-foreground mb-2">Driver Cost Calculation Method</label>
              <div class="flex items-center space-x-4">
                <label class="flex items-center">
                  <input
                    type="radio"
                    v-model="configForm.driver_cost_type"
                    value="per_day"
                    class="mr-2 text-blue-600 focus:ring-blue-500"
                  />
                  <span class="text-sm text-muted-foreground">Per Day (Based on ETA)</span>
                </label>
                <label class="flex items-center">
                  <input
                    type="radio"
                    v-model="configForm.driver_cost_type"
                    value="per_km"
                    class="mr-2 text-blue-600 focus:ring-blue-500"
                  />
                  <span class="text-sm text-muted-foreground">Per Kilometer (Based on Distance)</span>
                </label>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label for="driver_cost_per_day" class="block text-sm font-medium text-muted-foreground mb-2">
                  Driver Cost per Day (Rp)
                </label>
                <input
                  id="driver_cost_per_day"
                  v-model="configForm.driver_cost_per_day"
                  type="number"
                  min="0"
                  step="1000"
                  class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-primary focus:border-primary bg-background text-foreground"
                  placeholder="Enter cost per day"
                />
              </div>
              <div>
                <label for="driver_cost_per_day" class="block text-sm font-medium text-muted-foreground mb-2">
                  Driver Cost per Kilometer (Rp)
                </label>
                <input
                  id="driver_cost_per_km"
                  v-model="configForm.driver_cost_per_km"
                  type="number"
                  min="0"
                  step="100"
                  class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-primary focus:border-primary bg-background text-foreground"
                  placeholder="Enter cost per km"
                />
              </div>
            </div>

            <div class="mt-3 p-3 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/30 dark:border-green-900/50">
              <p class="text-sm text-green-800 dark:text-green-300">
                <strong>Formula:</strong> 
                <span v-if="configForm.driver_cost_type === 'per_day'">
                  Driver Cost = ETA (Days) × Driver Cost per Day
                </span>
                <span v-else>
                  Driver Cost = Distance (KM) × Driver Cost per Kilometer
                </span>
              </p>
            </div>
          </div>

          <!-- Tax Configuration -->
          <div class="border rounded-lg p-4 bg-muted/30">
            <h4 class="text-md font-medium text-foreground mb-4 flex items-center">
              <Icon name="percent" class="h-5 w-5 mr-2 text-red-600" />
              Tax Configuration
            </h4>
            <div>
              <label for="tax_percentage" class="block text-sm font-medium text-muted-foreground mb-2">
                Tax Percentage (%)
              </label>
              <input
                id="tax_percentage"
                v-model="configForm.tax_percentage"
                type="number"
                min="0"
                max="100"
                step="0.01"
                class="w-full px-3 py-2 border rounded-md focus:ring-2 focus:ring-primary focus:border-primary bg-background text-foreground"
                placeholder="Enter tax percentage (e.g., 11 for 11%)"
              />
            </div>
            <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/30 dark:border-red-900/50">
              <p class="text-sm text-red-800 dark:text-red-300">
                <strong>Formula:</strong> Tax Amount = Sales Amount × Tax Percentage ÷ 100
              </p>
              <p class="text-sm text-red-800 dark:text-red-300 mt-1">
                <strong>Net Sales:</strong> Net Sales = Sales Amount - Tax Amount
              </p>
            </div>
          </div>
        </div>

        <div class="flex justify-end space-x-3 mt-6">
          <Button @click="showConfigModal = false" variant="outline" class="px-4 py-2">
            Cancel
          </Button>
          <Button @click="saveConfiguration" :disabled="isSavingConfig" class="px-4 py-2 bg-primary hover:bg-primary/90 text-primary-foreground">
            <Icon v-if="isSavingConfig" name="loader" class="mr-2 h-4 w-4 animate-spin" />
            {{ isSavingConfig ? 'Saving...' : 'Save Configuration' }}
          </Button>
        </div>
        </div>
      </div>
    </div>

    

    <!-- Delete Confirmation Dialog -->
    <Dialog v-model:open="showDeleteDialog">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete Expedition</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete expedition "{{ expeditionToDelete?.order_number }}"? This action cannot be undone.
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

    <!-- Cancellation Modal -->
    <div v-if="showCancelModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
        <h3 class="text-lg font-semibold mb-4">Cancel Expedition</h3>
        <p class="text-sm text-gray-600 mb-4">
          You are about to cancel expedition <strong>{{ expeditionToCancel?.order_number }}</strong>.
          You can optionally add a cancellation charge.
        </p>
        
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Charge Amount (Optional)</label>
            <input
              v-model="cancelForm.charge_amount"
              type="number"
              step="0.01"
              min="0"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="0.00"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Charge Description (Optional)</label>
            <input
              v-model="cancelForm.charge_description"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="Cancellation charge"
            />
          </div>
        </div>
        
        <div class="flex justify-end space-x-3 mt-6">
          <Button @click="closeCancelModal" type="button" variant="outline">
            Cancel
          </Button>
          <Button @click="confirmCancellation" class="bg-red-600 hover:bg-red-700 text-white">
            Confirm Cancellation
          </Button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'
import Dialog from '@/components/ui/dialog/Dialog.vue'
import DialogContent from '@/components/ui/dialog/DialogContent.vue'
import DialogDescription from '@/components/ui/dialog/DialogDescription.vue'
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue'
import DialogHeader from '@/components/ui/dialog/DialogHeader.vue'
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue'
import Badge from '@/components/ui/badge/Badge.vue'
import { DropdownMenu, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuGroup, DropdownMenuSeparator, DropdownMenuShortcut } from '@/components/ui/dropdown-menu'
import ShippingInstructionPrint from '@/components/ShippingInstructionPrint.vue'
// XLSX now used in dedicated Report page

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
  tax_percentage?: number
  calculateTotalCost(): number
}

interface ExpeditionCostVendor {
  id: number
  sales_amount?: number
  total_cost?: number
  vendor_cost?: number
  deposit_cost?: number
  other_cost?: number
  tax_percentage?: number
  calculateTotalCost(): number
}

interface Charge {
  id: number
  expedition_id: number
  amount: string
  description: string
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
  description?: string
  industry_sector_id: number
  route_id: number
  expedition_type: 'vendor' | 'fleet'
  vendor_id?: number
  fleet_id?: number
  driver_id?: number
  eta: string
  user_id: number
  created_at: string
  updated_at: string
  status?: string
  industry_sector?: IndustrySector
  route?: { id: number; name: string; description?: string; moda?: string }
  vendor?: Vendor
  fleet?: Fleet
  driver?: Driver
  customer?: { id: number; name: string; address?: string; phone?: string; pic_name?: string; pic_phone?: string; email?: string }
  consignee?: { id: number; company: string; address?: string; phone?: string; email?: string }
  // Cost relationships
  fleet_costs?: ExpeditionCostFleet
  vendor_costs?: ExpeditionCostVendor
  charges?: Charge[]
  // Accessor methods from the Expedition model
  sales_amount?: number
  total_cost?: number
  // Additional properties for printing
  distance?: number
  detail_route?: string
  user?: { id: number; name: string; signature?: string }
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
      remark?: string;
    }[];
  }
}

interface Props {
  expeditions: Expedition[]
}

const props = defineProps<Props>()

// Configuration modal states
const showConfigModal = ref(false)
const isSavingConfig = ref(false)

// Configuration form
const configForm = ref({
  fuel_price_per_liter: 15000, // Default solar price
  driver_cost_type: 'per_day', // Default to per day calculation
  driver_cost_per_day: 200000, // Default cost per day
  driver_cost_per_km: 5000, // Default cost per km
  tax_percentage: 11, // Default tax percentage (11%)
})

const showDeleteDialog = ref(false)
const expeditionToDelete = ref<Expedition | null>(null)
const isDeleting = ref(false)
const showDispatchReceiveModal = ref(false)
const selectedExpedition = ref<Expedition | null>(null)
const searchQuery = ref('')
const filterType = ref('')
const filterStatus = ref('')
const filterDate = ref('')

// Pagination states
const currentPage = ref(1)
const itemsPerPage = 10
const isLoadingMore = ref(false)

// Status dropdown state
const openStatusDropdown = ref<number | null>(null)

// Cancellation modal state
const showCancelModal = ref(false)
const expeditionToCancel = ref<Expedition | null>(null)
const cancelForm = ref({
  charge_amount: '',
  charge_description: ''
})

// Available statuses
const availableStatuses = ['pending', 'in_progress', 'completed', 'cancelled', 'on_hold']

const filteredExpeditions = computed(() => {
  let filtered = props.expeditions
  
  // Search filter
  if (searchQuery.value) {
  const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter((expedition: Expedition) => {
      return expedition.order_number.toLowerCase().includes(query) ||
                         expedition.origin.toLowerCase().includes(query) ||
                         expedition.destination.toLowerCase().includes(query) ||
                         expedition.industry_sector?.name.toLowerCase().includes(query) ||
                         expedition.route?.name.toLowerCase().includes(query) ||
                         expedition.customer?.name.toLowerCase().includes(query) ||
                         expedition.consignee?.company.toLowerCase().includes(query) ||
                         expedition.vendor?.company.toLowerCase().includes(query) ||
                         expedition.fleet?.plate_number.toLowerCase().includes(query)
    })
  }

  // Type filter
  if (filterType.value) {
    filtered = filtered.filter((expedition: Expedition) => 
      expedition.expedition_type === filterType.value
    )
  }

  // Status filter
  if (filterStatus.value) {
    filtered = filtered.filter((expedition: Expedition) => 
      expedition.status === filterStatus.value
    )
  }

  // Date filter
  if (filterDate.value) {
    filtered = filtered.filter((expedition: Expedition) => {
      const travelDate = new Date(expedition.etd)
      const filterYear = parseInt(filterDate.value.split('-')[0])
      const filterMonth = parseInt(filterDate.value.split('-')[1]) - 1
      return travelDate.getFullYear() === filterYear && travelDate.getMonth() === filterMonth
    })
  }

  return filtered
})

const paginatedExpeditions = computed(() => {
  const startIndex = 0
  const endIndex = currentPage.value * itemsPerPage
  return filteredExpeditions.value.slice(startIndex, endIndex)
})

const hasMoreExpeditions = computed(() => {
  return paginatedExpeditions.value.length < filteredExpeditions.value.length
})

const loadMore = () => {
  if (hasMoreExpeditions.value && !isLoadingMore.value) {
    isLoadingMore.value = true
    setTimeout(() => {
      currentPage.value++
      isLoadingMore.value = false
    }, 500)
  }
}

// Reset pagination when filters change
const resetPagination = () => {
  currentPage.value = 1
}

// Watch for filter changes
watch([searchQuery, filterType, filterStatus, filterDate], () => {
  resetPagination()
})

const deleteExpedition = (expedition: Expedition) => {
  expeditionToDelete.value = expedition
  showDeleteDialog.value = true
}

const printShippingInstruction = (expedition: Expedition) => {
  // Check if goods exist before allowing print
  if (!expedition.expedition_goods) {
    alert('Please add goods data first before printing shipping instructions.')
    return
  }
  
  // Open shipping instruction print page in new window
  window.open(`/expeditions/${expedition.id}/print-shipping-instruction`, '_blank')
}

const printConsignmentNote = (expedition: Expedition) => {
  // Check if goods exist before allowing print
  if (!expedition.expedition_goods) {
    alert('Please add goods data first before printing consignment note.')
    return
  }
  
  // Open consignment note print page in new window
  window.open(route('expeditions.print-consignment-note', expedition.id), '_blank')
}


const printDispatchReceive = (expedition: Expedition) => {
  if (!expedition.expedition_goods) {
    alert('Please add goods data first before printing dispatch/receive.')
    return
  }
  window.open(route('expeditions.print-dispatch-receive', expedition.id), '_blank')
}

const openDispatchReceive = (expedition: Expedition) => {
  // Check if goods exist before allowing dispatch/receive
  if (!expedition.expedition_goods) {
    alert('Please add goods data first before managing dispatch/receive.')
    return
  }
  
  selectedExpedition.value = expedition
  showDispatchReceiveModal.value = true
}



const confirmDelete = () => {
  if (!expeditionToDelete.value) return
  
  isDeleting.value = true
  router.delete(route('expeditions.destroy', expeditionToDelete.value.id), {
    onFinish: () => {
      isDeleting.value = false
      showDeleteDialog.value = false
      expeditionToDelete.value = null
    }
  })
}

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const month = (date.getMonth() + 1).toString().padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

const formatCurrency = (amount: number) => {
  // Remove minus sign from currency format, keep only the number
  const absoluteAmount = Math.abs(amount)
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(absoluteAmount)
}

// Safely get industry sector description with truncation
const getIndustrySectorDescription = (expedition: Expedition) => {
  const description = expedition.industry_sector?.description
  if (!description || description.length === 0) return '-'
  return description.length > 20 ? description.substring(0, 20) + '...' : description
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

const getVendorCount = () => {
  return props.expeditions.filter((expedition: Expedition) => expedition.expedition_type === 'vendor').length
}

const getFleetCount = () => {
  return props.expeditions.filter((expedition: Expedition) => expedition.expedition_type === 'fleet').length
}

const getStatusCount = (status: string) => {
  return props.expeditions.filter((expedition: Expedition) => expedition.status === status).length
}

const getTotalSales = () => {
  const total = props.expeditions.reduce((sum: number, expedition: Expedition) => {
    let salesAmount = 0
    
    if (expedition.expedition_type === 'vendor' && expedition.vendor_costs) {
      salesAmount = expedition.vendor_costs.sales_amount || 0
    } else if (expedition.expedition_type === 'fleet' && expedition.fleet_costs) {
      salesAmount = expedition.fleet_costs.sales_amount || 0
    }
    
    return sum + salesAmount
  }, 0)
  
  return total
}

const getTotalTax = () => {
  const total = props.expeditions.reduce((sum: number, expedition: Expedition) => {
    const salesAmount = getSalesAmount(expedition)
    const taxPercentage = getCurrentTaxPercentage()
    const taxAmount = (salesAmount * taxPercentage) / 100
    return sum + taxAmount
  }, 0)
  
  return total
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

// Calculate total charges for an expedition
const getTotalCharges = (expedition: Expedition) => {
  if (!expedition.charges || expedition.charges.length === 0) return 0
  return expedition.charges.reduce((total, charge) => {
    return total + parseFloat(charge.amount)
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
  const taxPercentage = expedition.expedition_type === 'fleet' 
    ? expedition.fleet_costs?.tax_percentage || 11
    : expedition.vendor_costs?.tax_percentage || 11
  return (salesAmount * taxPercentage) / 100
}

// Calculate vendor total cost
const calculateVendorTotalCost = (expedition: Expedition) => {
  if (expedition.expedition_type !== 'vendor') return 0
  
  const vendor_costs = expedition.vendor_costs
  if (vendor_costs) {
    const vendorCost = parseFloat(vendor_costs.vendor_cost?.toString() || '0')
    const depositCost = parseFloat(vendor_costs.deposit_cost?.toString() || '0')
    const otherCost = parseFloat(vendor_costs.other_cost?.toString() || '0')
    const total = vendorCost + depositCost + otherCost
    
    return total
  }
  
  return expedition.total_cost || 0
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
    const total = transportationCost + fuelCost + tollingCost + portCost + insuranceCost + driverCost + depositCost + otherCost
    
    return total
  }
  
  return expedition.total_cost || 0
}

// Save configuration function
const saveConfiguration = () => {
  isSavingConfig.value = true
  
  // Save to localStorage for now (can be extended to save to backend)
  localStorage.setItem('expedition_cost_config', JSON.stringify(configForm.value))
  
  setTimeout(() => {
    isSavingConfig.value = false
    showConfigModal.value = false
    // You can add a success message here
  }, 1000)
}

// Load configuration on component mount
const loadConfiguration = () => {
  const savedConfig = localStorage.getItem('expedition_cost_config')
  if (savedConfig) {
    try {
      const config = JSON.parse(savedConfig)
      configForm.value = { ...configForm.value, ...config }
    } catch (error) {
      console.error('Error loading configuration:', error)
    }
  }
}

// Set current month as default filter
const setDefaultDateFilter = () => {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  filterDate.value = `${year}-${month}`
}

// Load configuration when component mounts
onMounted(() => {
  loadConfiguration()
  setDefaultDateFilter()
  
  // Add click outside handler for status dropdown
  document.addEventListener('click', (event) => {
    const target = event.target as HTMLElement
    if (!target.closest('.relative')) {
      openStatusDropdown.value = null
    }
  })
})

// Goods management methods
const viewGoods = (expeditionId: number) => {
  // Navigate to goods detail page
  router.visit(route('expeditions.goods.show', expeditionId))
}

// Report export moved to dedicated Report page

const createGoods = (expeditionId: number) => {
  // Navigate to create goods page
  router.visit(route('expeditions.goods.create', expeditionId))
}

// Status management methods
const toggleStatusDropdown = (expeditionId: number) => {
  if (openStatusDropdown.value === expeditionId) {
    openStatusDropdown.value = null
  } else {
    openStatusDropdown.value = expeditionId
  }
}

const updateExpeditionStatus = (expeditionId: number, newStatus: string) => {
  // Close dropdown
  openStatusDropdown.value = null
  
  // If status is cancelled, show modal for charge input
  if (newStatus === 'cancelled') {
    const expedition = props.expeditions.find(exp => exp.id === expeditionId)
    if (expedition) {
      expeditionToCancel.value = expedition
      cancelForm.value = {
        charge_amount: '',
        charge_description: ''
      }
      showCancelModal.value = true
    }
  } else {
    // Update expedition status directly for non-cancelled statuses
    router.patch(route('expeditions.update-status', expeditionId), {
      status: newStatus
    })
  }
}

const formatStatus = (status: string) => {
  const statusMap: Record<string, string> = {
    'pending': 'Pending',
    'in_progress': 'In Progress',
    'completed': 'Completed',
    'cancelled': 'Cancelled',
    'on_hold': 'On Hold'
  }
  return statusMap[status] || status
}

const getStatusBadgeClasses = (status: string) => {
  const baseClasses = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium'
  
  switch (status) {
    case 'pending':
      return `${baseClasses} bg-yellow-100 text-yellow-800 hover:bg-yellow-200`
    case 'in_progress':
      return `${baseClasses} bg-blue-100 text-blue-800 hover:bg-blue-200`
    case 'completed':
      return `${baseClasses} bg-green-100 text-green-800 hover:bg-green-200`
    case 'cancelled':
      return `${baseClasses} bg-red-100 text-red-800 hover:bg-red-200`
    case 'on_hold':
      return `${baseClasses} bg-gray-100 text-gray-800 hover:bg-gray-200`
    default:
      return `${baseClasses} bg-gray-100 text-gray-800 hover:bg-gray-200`
  }
}

const getStatusDotClasses = (status: string) => {
  switch (status) {
    case 'pending':
      return 'bg-yellow-500'
    case 'in_progress':
      return 'bg-blue-500'
    case 'completed':
      return 'bg-green-500'
    case 'cancelled':
      return 'bg-red-500'
    case 'on_hold':
      return 'bg-gray-500'
    default:
      return 'bg-gray-500'
  }
}

// Cancellation modal functions
const confirmCancellation = () => {
  if (!expeditionToCancel.value) return
  
  const payload: any = {
    status: 'cancelled'
  }
  
  // Add charge data if provided
  if (cancelForm.value.charge_amount && parseFloat(cancelForm.value.charge_amount) > 0) {
    payload.charge_amount = parseFloat(cancelForm.value.charge_amount)
    payload.charge_description = cancelForm.value.charge_description || 'Cancellation charge'
  }
  
  router.patch(route('expeditions.update-status', expeditionToCancel.value.id), payload, {
    onFinish: () => {
      closeCancelModal()
    }
  })
}

const closeCancelModal = () => {
  showCancelModal.value = false
  expeditionToCancel.value = null
  cancelForm.value = {
    charge_amount: '',
    charge_description: ''
  }
}
</script>

<style scoped>
table {
  width: 100%;
}

th, td {
  padding: 1rem;
  text-align: left;
  vertical-align: top;
}

.overflow-x-auto {
  scrollbar-width: thin;
  /* Use theme variables for track/thumb to adapt to dark mode */
  scrollbar-color: var(--border) var(--muted);
}

.overflow-x-auto::-webkit-scrollbar {
  height: 8px;
}

.overflow-x-auto::-webkit-scrollbar-track {
  background: var(--muted);
}

.overflow-x-auto::-webkit-scrollbar-thumb {
  background: var(--border);
  border-radius: 4px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
  background: var(--ring);
}
</style>

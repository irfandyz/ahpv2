<template>
  <AppLayout :title="`Edit Goods - ${expedition.order_number}`">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Edit Goods</h1>
          <p class="text-muted-foreground">Order #{{ expedition.order_number }}</p>
        </div>
        <div class="flex items-center space-x-3">
          <Button 
            @click="goBack" 
            variant="outline" 
            size="sm"
          >
            <Icon name="arrow-left" class="h-4 w-4 mr-2" />
            Back to Goods
          </Button>
        </div>
      </div>

      <!-- Expedition Info -->
      <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Expedition Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <p class="text-sm text-gray-600">Customer</p>
            <p class="font-medium">{{ expedition.customer?.name }}</p>
          </div>
          <div>
            <p class="text-sm text-gray-600">Consignee</p>
            <p class="font-medium">{{ expedition.consignee?.company }}</p>
          </div>
          <div>
            <p class="text-sm text-gray-600">Route</p>
            <p class="font-medium">{{ expedition.route?.name }} - Rp.{{ expedition.route?.ratio_cost.toLocaleString('id-ID') }}</p>
          </div>
          <div>
            <p class="text-sm text-gray-600">ETD (Estimated Time of Departure)</p>
            <p class="font-medium">{{ formatDate(expedition.etd) }}</p>
          </div>
        </div>
      </div>

      <!-- Goods Form -->
      <form @submit.prevent="submitForm" class="space-y-6">
        <!-- Dispatch/Receive Info -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Dispatch & Receive Information</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Dispatch Date</label>
              <input
                v-model="form.date_dispatch"
                type="date"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Receive Date</label>
              <input
                v-model="form.date_receive"
                type="date"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Dispatch Remarks</label>
              <textarea
                v-model="form.remark_dispatch"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter dispatch remarks..."
              ></textarea>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Receive Remarks</label>
              <textarea
                v-model="form.remark_receive"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter receive remarks..."
              ></textarea>
            </div>
          </div>
        </div>

                 <!-- Goods Summary Info -->
         <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
           <h2 class="text-lg font-semibold text-gray-900 mb-4">Goods Summary</h2>
           <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
             <div>
               <label class="block text-sm font-medium text-gray-700 mb-2">Total Goods</label>
               <input
                 v-model="form.total_goods"
                 type="text"
                 min="0"
                 class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                 placeholder="Enter total goods..."
               />
             </div>
             <div>
               <label class="block text-sm font-medium text-gray-700 mb-2">Gross Weight (kg)</label>
               <input
                 v-model="form.gross_weight"
                 type="number"
                 min="0"
                 class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                 placeholder="Enter gross weight..."
               />
             </div>
             <div>
               <label class="block text-sm font-medium text-gray-700 mb-2">Dimension Total (m³)</label>
               <input
                 v-model="form.dimension_total"
                 type="number"
                 min="0"
                 step="0.01"
                 class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                 placeholder="Enter dimension total..."
               />
             </div>
             <div>
               <label class="block text-sm font-medium text-gray-700 mb-2">Packaging</label>
               <input
                 v-model="form.packaging"
                 type="text"
                 class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                 placeholder="e.g., boxes, crates, pallets..."
               />
             </div>
           </div>
           
                       <!-- Good Description -->
            <div class="mt-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">Goods Description</label>
              <input
                v-model="form.good_description"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter general description of all goods..."
              />
            </div>
            
            <!-- Special Instruction -->
            <div class="mt-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">Special Instruction</label>
              <textarea
                v-model="form.special_instruction"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter special instructions for handling, delivery, or other requirements..."
              ></textarea>
            </div>
         </div>

        <!-- Goods Details -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-900">Goods Details</h2>
            <Button 
              @click="addGood" 
              type="button"
              variant="outline" 
              size="sm"
            >
              <Icon name="plus" class="h-4 w-4 mr-2" />
              Add Good
            </Button>
          </div>
          
          <div v-if="form.goods.length === 0" class="text-center py-8 text-gray-500">
            <Icon name="package" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
            <p>No goods added yet. Click "Add Good" to get started.</p>
          </div>

          <div v-else class="space-y-4">
            <div 
              v-for="(good, index) in form.goods" 
              :key="index"
              class="border border-gray-200 rounded-lg p-4"
            >
              <div class="flex items-center justify-between mb-3">
                <h3 class="font-medium text-gray-900">Good #{{ index + 1 }}</h3>
                <Button 
                  @click="removeGood(index)" 
                  type="button"
                  variant="outline" 
                  size="sm"
                  class="text-red-600 hover:text-red-700"
                >
                  <Icon name="trash" class="h-4 w-4 mr-2" />
                  Remove
                </Button>
              </div>
              
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                  <input
                    v-model="good.name"
                    type="text"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="Enter good name..."
                  />
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                  <input
                    v-model="good.quantity"
                    type="text"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="Enter quantity..."
                  />
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Unit</label>
                  <input
                    v-model="good.unit"
                    type="text"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="e.g., kg, pcs, boxes..."
                  />
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                  <select
                    v-model="good.type"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  >
                    <option value="volume">Volume (H × W × L ÷ ratio)</option>
                    <option value="quantity">Quantity</option>
                  </select>
                </div>
                                 <div>
                   <label class="block text-sm font-medium text-gray-700 mb-2">Dimensions (cm)</label>
                   <div class="flex gap-2">
                     <div class="flex-1">
                       <div class="relative">
                         <input
                           v-model="good.length"
                           type="number"
                           min="0"
                           step="0.01"
                           class="w-full px-3 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="L"
                         />
                         <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                           <span class="text-sm text-gray-500">cm</span>
                         </div>
                       </div>
                       <label class="block text-xs text-gray-500 mt-1 text-center">Length</label>
                     </div>
                     <div class="flex-1">
                       <div class="relative">
                         <input
                           v-model="good.width"
                           type="number"
                           min="0"
                           step="0.01"
                           class="w-full px-3 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="W"
                         />
                         <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                           <span class="text-sm text-gray-500">cm</span>
                         </div>
                       </div>
                       <label class="block text-xs text-gray-500 mt-1 text-center">Width</label>
                     </div>
                     <div class="flex-1">
                       <div class="relative">
                         <input
                           v-model="good.height"
                           type="number"
                           min="0"
                           step="0.01"
                           class="w-full px-3 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="H"
                         />
                         <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                           <span class="text-sm text-gray-500">cm</span>
                         </div>
                       </div>
                       <label class="block text-xs text-gray-500 mt-1 text-center">Height</label>
                     </div>
                   </div>
                 </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Remarks</label>
                  <input
                    v-model="good.remark"
                    type="text"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="Optional remarks..."
                  />
                </div>
                
                <!-- Type Selection and Volume Calculation -->
                <div class="md:col-span-2">
                  <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-6">
                    <h4 class="text-sm font-semibold text-blue-900 mb-4 flex items-center">
                      <Icon name="calculator" class="h-4 w-4 mr-2" />
                      Volume Calculation Method
                    </h4>
                    
                    <!-- Type Selection with Radio Switches -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                      <!-- Volume Type Option -->
                      <div 
                        @click="good.type = 'volume'"
                        :class="[
                          'relative cursor-pointer rounded-lg border-2 p-4 transition-all duration-200 hover:shadow-md',
                          good.type === 'volume' 
                            ? 'border-blue-500 bg-blue-50 shadow-md' 
                            : 'border-gray-200 bg-white hover:border-blue-300'
                        ]"
                      >
                        <div class="flex items-center justify-between mb-3">
                          <div class="flex items-center">
                            <div class="relative">
                              <input
                                type="radio"
                                :value="'volume'"
                                v-model="good.type"
                                class="sr-only"
                              />
                              <div class="w-5 h-5 border-2 rounded-full flex items-center justify-center transition-all duration-200"
                                   :class="good.type === 'volume' ? 'border-blue-500' : 'border-gray-300'">
                                <div v-if="good.type === 'volume'" class="w-3 h-3 bg-blue-500 rounded-full"></div>
                              </div>
                            </div>
                            <span class="ml-3 font-medium text-gray-900">Volume Calculation</span>
                          </div>
                          <Icon 
                            name="box" 
                            :class="good.type === 'volume' ? 'h-5 w-5 text-blue-500' : 'h-5 w-5 text-gray-400'"
                          />
                        </div>
                        <p class="text-sm text-gray-600 mb-3">Calculate volume using Height × Width × Length ÷ Ratio Cost</p>
                        <div class="text-xs text-blue-600 font-mono bg-blue-100 px-2 py-1 rounded">
                          Formula: H × W × L ÷ Ratio Cost
                        </div>
                      </div>
                      
                      <!-- Quantity Type Option -->
                      <div 
                        @click="good.type = 'quantity'"
                        :class="[
                          'relative cursor-pointer rounded-lg border-2 p-4 transition-all duration-200 hover:shadow-md',
                          good.type === 'quantity' 
                            ? 'border-green-500 bg-green-50 shadow-md' 
                            : 'border-gray-200 bg-white hover:border-green-300'
                        ]"
                      >
                        <div class="flex items-center justify-between mb-3">
                          <div class="flex items-center">
                            <div class="relative">
                              <input
                                type="radio"
                                :value="'quantity'"
                                v-model="good.type"
                                class="sr-only"
                              />
                              <div class="w-5 h-5 border-2 rounded-full flex items-center justify-center transition-all duration-200"
                                   :class="good.type === 'quantity' ? 'border-green-500' : 'border-gray-300'">
                                <div v-if="good.type === 'quantity'" class="w-3 h-3 bg-green-500 rounded-full"></div>
                              </div>
                            </div>
                            <span class="ml-3 font-medium text-gray-900">Direct Quantity</span>
                          </div>
                          <Icon 
                            name="hash" 
                            :class="good.type === 'quantity' ? 'h-5 w-5 text-green-500' : 'h-5 w-5 text-gray-400'"
                          />
                        </div>
                        <p class="text-sm text-gray-600 mb-3">Use quantity directly as volume unit</p>
                        <div class="text-xs text-green-600 font-mono bg-green-100 px-2 py-1 rounded">
                          Formula: Quantity
                        </div>
                      </div>
                    </div>
                    
                    <!-- Volume Calculation Display -->
                    <div class="bg-white rounded-lg border border-blue-200 p-4">
                      <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center">
                          <Icon name="info" class="h-4 w-4 text-blue-500 mr-2" />
                          <span class="text-sm font-medium text-blue-900">Current Calculation</span>
                        </div>
                        <div class="flex items-center space-x-2">
                          <span class="text-xs text-gray-500">Result:</span>
                          <span class="text-lg font-bold text-blue-900">
                            {{ calculateVolume(good) }}
                          </span>
                          <span class="text-sm font-medium text-blue-700">
                            {{ good.type === 'quantity' ? (good.unit || 'unit') : 'cm³' }}
                          </span>
                        </div>
                      </div>
                      
                      <!-- Calculation Details -->
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 rounded-lg p-3">
                          <div class="text-xs text-gray-500 mb-1">Input Values</div>
                          <div v-if="good.type === 'quantity'" class="space-y-1">
                            <div class="flex justify-between text-sm">
                              <span class="text-gray-600">Quantity:</span>
                              <span class="font-medium">{{ good.quantity || '0' }} {{ good.unit || 'unit' }}</span>
                            </div>
                          </div>
                          <div v-else class="space-y-1">
                            <div class="flex justify-between text-sm">
                              <span class="text-gray-600">Height:</span>
                              <span class="font-medium">{{ good.height || '0' }} cm</span>
                            </div>
                            <div class="flex justify-between text-sm">
                              <span class="text-gray-600">Width:</span>
                              <span class="font-medium">{{ good.width || '0' }} cm</span>
                            </div>
                            <div class="flex justify-between text-sm">
                              <span class="text-gray-600">Length:</span>
                              <span class="font-medium">{{ good.length || '0' }} cm</span>
                            </div>
                          </div>
                        </div>
                        
                        <div class="bg-blue-50 rounded-lg p-3">
                          <div class="text-xs text-blue-600 mb-1">Calculation</div>
                          <div v-if="good.type === 'quantity'" class="text-sm">
                            <div class="font-mono text-blue-800">
                              Volume = {{ good.quantity || '0' }} {{ good.unit || 'unit' }}
                            </div>
                            <div class="text-xs text-blue-600 mt-1">
                              Using quantity directly
                            </div>
                          </div>
                          <div v-else class="text-sm">
                            <div class="font-mono text-blue-800">
                              Volume = {{ good.height || '0' }} × {{ good.width || '0' }} × {{ good.length || '0' }} ÷ {{ ratioCost }}
                            </div>
                            <div class="text-xs text-blue-600 mt-1">
                              = {{ ((parseFloat(good.height || '0') || 0) * (parseFloat(good.width || '0') || 0) * (parseFloat(good.length || '0') || 0) / (ratioCost || 1)).toFixed(2) }} cm³
                            </div>
                          </div>
                        </div>
                      </div>
                      
                      <!-- Validation Status -->
                      <div v-if="good.type === 'volume' && (!good.length || !good.width || !good.height)" 
                           class="mt-3 p-2 bg-amber-50 border border-amber-200 rounded-lg">
                        <div class="flex items-center text-amber-700">
                          <Icon name="alert-triangle" class="h-4 w-4 mr-2" />
                          <span class="text-xs">Please fill in all dimensions (L, W, H) for volume calculation</span>
                        </div>
                      </div>
                      
                      <div v-if="good.type === 'quantity' && !good.quantity" 
                           class="mt-3 p-2 bg-amber-50 border border-amber-200 rounded-lg">
                        <div class="flex items-center text-amber-700">
                          <Icon name="alert-triangle" class="h-4 w-4 mr-2" />
                          <span class="text-xs">Please enter quantity for direct volume calculation</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              
            </div>
          </div>
        </div>

        <!-- Total Sales and Sales Amount Input -->
        <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-lg">
          <div class="flex items-center justify-between">
            <div class="text-sm text-amber-800"><span class="font-medium">Total Sales (Volume × Ratio Cost):</span></div>
            <div class="text-sm font-semibold text-amber-900">{{ formatCurrency(totalSales) }}</div>
          </div>
          <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Sales Amount (IDR)</label>
              <input
                v-model.number="form.sales_amount"
                type="number"
                min="0"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter sales amount or use Total Sales"
              />
              <p class="text-xs text-gray-500 mt-1">Default uses current {{ props.expedition.expedition_type === 'vendor' ? 'vendor' : 'fleet' }} sales amount if available.</p>
            </div>
            <div class="md:col-span-1 flex md:justify-end">
              <Button type="button" variant="outline" @click="useTotalSales">Use Total Sales</Button>
            </div>
          </div>
        </div>

        <!-- Total Volume Summary -->
        <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
          <div class="flex items-center justify-between">
            <div class="text-sm text-blue-800"><span class="font-medium">Total Volume:</span></div>
            <div class="text-sm font-semibold text-blue-900">{{ totalCalculatedVolume.toFixed(2) }} m³</div>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end space-x-3">
          <Button 
            @click="goBack" 
            type="button"
            variant="outline"
          >
            Cancel
          </Button>
          <Button 
            type="submit"
            :disabled="isSubmitting"
            variant="default"
          >
            <Icon v-if="isSubmitting" name="loader" class="h-4 w-4 mr-2 animate-spin" />
            {{ isSubmitting ? 'Updating...' : 'Update Goods' }}
          </Button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'

interface Props {
  expedition: any
}

const props = defineProps<Props>()

const isSubmitting = ref(false)

const form = ref({
  remark_dispatch: '',
  remark_receive: '',
  date_dispatch: '',
  date_receive: '',
  total_goods: '',
  gross_weight: '',
  dimension_total: '',
  packaging: '',
  good_description: '',
  special_instruction: '',
  goods: [
    {
      name: '',
      quantity: '',
      unit: '',
      length: '',
      width: '',
      height: '',
      remark: '',
      type: 'volume'
    }
  ],
  sales_amount: (props.expedition.vendor_costs?.sales_amount ?? props.expedition.fleet_costs?.sales_amount ?? 0) as any
})

const formatDate = (date: string | Date | null) => {
  if (!date) return 'Not set'
  return new Date(date).toLocaleDateString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric'
  })
}

const formatDateForInput = (date: string | Date | null) => {
  if (!date) return ''
  const d = new Date(date)
  return d.toISOString().split('T')[0]
}

const addGood = () => {
  form.value.goods.push({
    name: '',
    quantity: '',
    unit: '',
    length: '',
    width: '',
    height: '',
    remark: '',
    type: 'volume'
  })
}

const removeGood = (index: number) => {
  if (form.value.goods.length > 1) {
    form.value.goods.splice(index, 1)
  }
}



const loadExistingData = () => {
  if (props.expedition.expedition_goods) {
    const goods = props.expedition.expedition_goods
    
    // Load dispatch/receive info
    form.value.remark_dispatch = goods.remark_dispatch || ''
    form.value.remark_receive = goods.remark_receive || ''
    form.value.date_dispatch = formatDateForInput(goods.date_dispatch)
    form.value.date_receive = formatDateForInput(goods.date_receive)
    
         // Load goods summary info
     form.value.total_goods = goods.total_goods || ''
     form.value.gross_weight = goods.gross_weight || ''
     form.value.dimension_total = goods.dimension_total || ''
     form.value.packaging = goods.packaging || ''
     form.value.good_description = goods.good_description || ''
     form.value.special_instruction = goods.special_instruction || ''
    
         // Load goods details
     if (goods.good_details && goods.good_details.length > 0) {
       form.value.goods = goods.good_details.map((good: any) => ({
         name: good.name || '',
         quantity: good.quantity || '',
         unit: good.unit || '',
         length: good.length || '',
         width: good.width || '',
         height: good.height || '',
         remark: good.remark || '',
         type: good.type || 'volume'
       }))
     } else {
       // If no existing goods, start with one empty form
       form.value.goods = [{
         name: '',
         quantity: '',
         unit: '',
         length: '',
         width: '',
         height: '',
         remark: '',
         type: 'volume'
       }]
     }
     
           // Load sales amount
      if (goods.sales_amount) {
        form.value.sales_amount = goods.sales_amount
      }
  }
}

const submitForm = () => {
  isSubmitting.value = true
  
  // Validate that at least one good has all required fields
  const validGoods = form.value.goods.filter(good => 
    good.name.trim() && good.quantity.trim() && good.unit.trim()
  )
  
  if (validGoods.length === 0) {
    alert('Please add at least one good with all required fields.')
    isSubmitting.value = false
    return
  }
  
  // Update form with valid goods only
  form.value.goods = validGoods
  
  router.put(route('expeditions.goods.update', props.expedition.id), form.value, {
    onFinish: () => {
      isSubmitting.value = false
    }
  })
}

const goBack = () => {
  router.visit(route('expeditions.goods.show', props.expedition.id))
}

const calculateVolume = (good: any) => {
  if (good.type === 'quantity') {
    const quantity = parseFloat(good.quantity) || 0
    return quantity.toFixed(2)
  }
  const height = parseFloat(good.height) || 0
  const width = parseFloat(good.width) || 0
  const length = parseFloat(good.length) || 0
  const ratioCost = props.expedition.route?.ratio_cost || 1
  
  if (height === 0 || width === 0 || length === 0) {
    return '0.00'
  }
  
  const volume = (height * width * length) / ratioCost
  return volume.toFixed(2)
}

const totalCalculatedVolume = computed(() => {
  const sum = form.value.goods.reduce((acc: number, good: any) => {
    const v = parseFloat(calculateVolume(good))
    return acc + (isNaN(v) ? 0 : v)
  }, 0)
  return sum
})

const ratioCost = computed(() => props.expedition.route?.ratio_cost || 1)
const totalSales = computed(() => totalCalculatedVolume.value * Number(ratioCost.value))

const useTotalSales = () => {
  form.value.sales_amount = Math.round(totalSales.value)
}

const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(amount || 0)
}

// Load existing data when component mounts
onMounted(() => {
  loadExistingData()
})

// Keep dimension_total synced with calculated total
watch(
  () => form.value.goods,
  () => {
    form.value.dimension_total = totalCalculatedVolume.value.toString()
  },
  { deep: true }
)
</script>

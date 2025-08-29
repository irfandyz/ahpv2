<template>
  <div class="relative">
    <!-- Enhanced Loading State -->
    <div v-if="loading" class="absolute inset-0 bg-gradient-to-br from-white/90 to-gray-50/90 backdrop-blur-sm flex items-center justify-center z-10 rounded-lg">
      <div class="text-center">
        <div class="relative">
          <div class="w-16 h-16 border-4 border-emerald-200 rounded-full animate-spin"></div>
          <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-8 h-8 border-4 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
        </div>
        <p class="mt-3 text-sm font-medium text-emerald-600">Loading chart data...</p>
      </div>
    </div>
    
    <!-- Enhanced Empty State -->
    <div v-if="!loading && (!chartData || chartData.length === 0)" class="text-center py-12">
      <div class="relative">
        <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-full flex items-center justify-center">
          <svg class="w-10 h-10 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
          </svg>
        </div>
        <div class="absolute -top-1 -right-1 w-6 h-6 bg-yellow-100 border-2 border-yellow-200 rounded-full flex items-center justify-center">
          <svg class="w-3 h-3 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
          </svg>
        </div>
      </div>
      <h3 class="text-lg font-semibold text-gray-700 mb-2">No Data Available</h3>
      <p class="text-gray-500 mb-4">No {{ type }} cost data found for the selected period.</p>
      <div class="flex items-center justify-center space-x-2 text-sm text-gray-400">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span>Try adjusting your filters or date range</span>
      </div>
    </div>
    
    <!-- Enhanced Chart Container -->
    <div v-else class="relative">
      <!-- Chart Header with Stats -->
      <div class="mb-4 p-4 bg-gradient-to-r from-emerald-50 to-teal-50 rounded-lg border border-emerald-100">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="p-2 bg-emerald-100 rounded-lg">
              <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
              </svg>
            </div>
            <div>
              <h4 class="text-sm font-semibold text-emerald-900">{{ type === 'vendor' ? 'Vendor' : 'Fleet' }} Cost Analysis</h4>
              <p class="text-xs text-emerald-600">{{ chartData.length }} {{ type === 'vendor' ? 'vendors' : 'fleets' }} analyzed</p>
            </div>
          </div>
          <div class="text-right">
            <div class="text-xs text-emerald-600">Total Cost</div>
            <div class="text-lg font-bold text-emerald-900">
              {{ formatCurrency(chartData.reduce((sum, item) => sum + item.cost, 0)) }}
            </div>
          </div>
        </div>
      </div>
      
      <!-- Enhanced Chart Layout -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Enhanced Chart Canvas -->
        <div class="relative bg-white rounded-lg border border-gray-100 p-4 shadow-sm">
          <canvas ref="chartRef" class="w-full h-64 cursor-pointer"></canvas>
          
          <!-- Center Label -->
          <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
            <div class="text-center">
              <div class="text-2xl font-bold text-gray-400">
                {{ chartData.length }}
              </div>
              <div class="text-xs text-gray-500 uppercase tracking-wide">
                {{ type === 'vendor' ? 'Vendors' : 'Fleets' }}
              </div>
            </div>
          </div>
          
          <!-- Chart Interaction Hint -->
          <div class="absolute bottom-2 right-2 flex items-center space-x-1 text-xs text-gray-400">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.122 2.122"></path>
            </svg>
            <span>Hover for details</span>
          </div>
        </div>
        
        <!-- Enhanced Legend -->
        <div class="space-y-3">
          <h4 class="font-semibold text-gray-900 mb-4 flex items-center">
            <svg class="w-4 h-4 mr-2 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
            Cost Breakdown
          </h4>
          
          <div class="space-y-3 max-h-56 overflow-y-auto pr-2">
            <div 
              v-for="(item, index) in chartData" 
              :key="item.name" 
              class="group relative p-3 bg-gray-50 rounded-lg border border-gray-100 hover:bg-gray-100 hover:border-gray-200 transition-all duration-200 cursor-pointer"
              @mouseenter="highlightSegment(index)"
              @mouseleave="resetHighlight()"
            >
              <div class="flex items-center justify-between">
                <div class="flex items-center flex-1 min-w-0">
                  <div 
                    class="w-4 h-4 rounded-full mr-3 flex-shrink-0 shadow-sm"
                    :style="{ backgroundColor: getColor(item.name) }"
                  ></div>
                  <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium text-gray-900 truncate">{{ item.name }}</div>
                    <div class="text-xs text-gray-500">{{ item.percentage }}% of total</div>
                  </div>
                </div>
                <div class="text-right ml-3">
                  <div class="text-sm font-bold text-gray-900">{{ formatCurrency(item.cost) }}</div>
                  <div class="text-xs text-gray-500">
                    {{ index + 1 }}{{ getOrdinalSuffix(index + 1) }} highest
                  </div>
                </div>
              </div>
              
              <!-- Progress Bar -->
              <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
                <div 
                  class="h-2 rounded-full transition-all duration-300"
                  :style="{ 
                    width: item.percentage + '%',
                    backgroundColor: getColor(item.name)
                  }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick, computed } from 'vue'
import Chart from 'chart.js/auto'

interface ChartItem {
  name: string
  cost: number
  percentage: number
}

interface Props {
  data: ChartItem[]
  loading: boolean
  type: 'vendor' | 'fleet'
}

const props = defineProps<Props>()

const chartRef = ref<HTMLCanvasElement>()
let chart: Chart | null = null

const chartData = computed(() => {
  if (!props.data) return []
  return props.data
})

// Color palette for chart
const colors = [
  '#3B82F6', '#EF4444', '#10B981', '#F59E0B', '#8B5CF6',
  '#EC4899', '#06B6D4', '#84CC16', '#F97316', '#6366F1'
]

const getColor = (name: string) => {
  if (name === 'Others') return '#6B7280'
  
  const index = chartData.value.findIndex(item => item.name === name)
  return colors[index % colors.length]
}

const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    notation: 'compact',
    maximumFractionDigits: 1
  }).format(amount)
}

const getOrdinalSuffix = (num: number) => {
  const j = num % 10
  const k = num % 100
  if (j === 1 && k !== 11) return 'st'
  if (j === 2 && k !== 12) return 'nd'
  if (j === 3 && k !== 13) return 'rd'
  return 'th'
}

const highlightSegment = (index: number) => {
  if (chart) {
    chart.setActiveElements([{ datasetIndex: 0, index }])
    chart.update()
  }
}

const resetHighlight = () => {
  if (chart) {
    chart.setActiveElements([])
    chart.update()
  }
}

const createChart = () => {
  if (!chartRef.value || !chartData.value.length) return
  
  const ctx = chartRef.value.getContext('2d')
  if (!ctx) return
  
  // Destroy existing chart
  if (chart) {
    chart.destroy()
  }
  
  chart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: chartData.value.map(item => item.name),
      datasets: [
        {
          data: chartData.value.map(item => item.cost),
          backgroundColor: chartData.value.map(item => getColor(item.name)),
          borderWidth: 3,
          borderColor: '#ffffff',
          hoverBorderWidth: 4,
          hoverBorderColor: '#ffffff'
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 1200,
        easing: 'easeInOutQuart' as any,
        animateRotate: true,
        animateScale: true
      },
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          backgroundColor: 'rgba(17, 24, 39, 0.95)',
          titleColor: '#F9FAFB',
          bodyColor: '#F9FAFB',
          borderColor: 'rgba(229, 231, 235, 0.2)',
          borderWidth: 1,
          cornerRadius: 8,
          displayColors: true,
          titleFont: {
            family: 'Inter, sans-serif',
            size: 14,
            weight: '600'
          },
          bodyFont: {
            family: 'Inter, sans-serif',
            size: 13
          },
          padding: 12,
          callbacks: {
            title: function(context) {
              const item = chartData.value[context[0].dataIndex]
              const icon = props.type === 'vendor' ? '🏢' : '🚛'
              return `${icon} ${item?.name || context[0].label}`
            },
            label: function(context) {
              const label = context.label || ''
              const value = context.parsed
              const percentage = chartData.value[context.dataIndex]?.percentage || 0
              const rank = context.dataIndex + 1
              const suffix = getOrdinalSuffix(rank)
              
              return [
                `💰 Cost: ${formatCurrency(value)}`,
                `📊 Percentage: ${percentage}%`,
                `🏆 Rank: ${rank}${suffix} highest`
              ]
            },
            afterBody: function(context) {
              const item = chartData.value[context[0].dataIndex]
              if (!item) return []
              
              const totalCost = chartData.value.reduce((sum, i) => sum + i.cost, 0)
              const costRatio = ((item.cost / totalCost) * 100).toFixed(1)
              
              return [
                '',
                `📈 Cost Ratio: ${costRatio}% of total`,
                `💡 ${item.cost > totalCost * 0.3 ? 'Major cost contributor' : 'Minor cost contributor'}`
              ]
            }
          }
        }
      },
      cutout: '65%',
      radius: '90%'
    }
  })
}

const updateChart = () => {
  nextTick(() => {
    createChart()
  })
}

// Watch for data changes
watch(() => props.data, updateChart, { deep: true })

onMounted(() => {
  updateChart()
})
</script>

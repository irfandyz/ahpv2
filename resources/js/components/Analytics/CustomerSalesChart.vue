<template>
  <div class="relative">
    <!-- Enhanced Loading State -->
    <div v-if="loading" class="absolute inset-0 bg-gradient-to-br from-white/90 to-gray-50/90 backdrop-blur-sm flex items-center justify-center z-10 rounded-lg">
      <div class="text-center">
        <div class="relative">
          <div class="w-16 h-16 border-4 border-blue-200 rounded-full animate-spin"></div>
          <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
        </div>
        <p class="mt-3 text-sm font-medium text-blue-600">Loading customer data...</p>
      </div>
    </div>
    
    <!-- Enhanced Empty State -->
    <div v-if="!loading && (!chartData || chartData.length === 0)" class="text-center py-12">
      <div class="relative">
        <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center">
          <svg class="w-10 h-10 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
          </svg>
        </div>
        <div class="absolute -top-1 -right-1 w-6 h-6 bg-cyan-100 border-2 border-cyan-200 rounded-full flex items-center justify-center">
          <svg class="w-3 h-3 text-cyan-500" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
          </svg>
        </div>
      </div>
      <h3 class="text-lg font-semibold text-gray-700 mb-2">No Customer Data</h3>
      <p class="text-gray-500 mb-4">No customer sales data found for the selected period.</p>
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
      <div class="mb-4 p-4 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-lg border border-blue-100">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="p-2 bg-blue-100 rounded-lg">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
              </svg>
            </div>
            <div>
              <h4 class="text-sm font-semibold text-blue-900">Customer Sales Ranking</h4>
              <p class="text-xs text-blue-600">{{ chartData.length }} customers analyzed</p>
            </div>
          </div>
          <div class="text-right">
            <div class="text-xs text-blue-600">Total Sales</div>
            <div class="text-lg font-bold text-blue-900">
              {{ formatCurrency(chartData.reduce((sum, item) => sum + item.total_sales, 0)) }}
            </div>
          </div>
        </div>
      </div>
      
      <!-- Enhanced Chart Layout -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Enhanced Chart Canvas -->
        <div class="relative bg-white rounded-lg border border-gray-100 p-4 shadow-sm">
          <canvas ref="chartRef" class="w-full h-80 cursor-pointer"></canvas>
          
          <!-- Chart Interaction Hint -->
          <div class="absolute bottom-2 right-2 flex items-center space-x-1 text-xs text-gray-400">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.122 2.122"></path>
            </svg>
            <span>Hover for details</span>
          </div>
        </div>
        
        <!-- Enhanced Customer Table -->
        <div class="space-y-3">
          <h4 class="font-semibold text-gray-900 mb-4 flex items-center">
            <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
            Customer Details
          </h4>
          
          <div class="space-y-3 max-h-80 overflow-y-auto pr-2">
            <div 
              v-for="(customer, index) in chartData" 
              :key="customer.name"
              class="group relative p-4 bg-gradient-to-r from-gray-50 to-gray-100 rounded-lg border border-gray-200 hover:from-blue-50 hover:to-cyan-50 hover:border-blue-200 transition-all duration-300 cursor-pointer shadow-sm hover:shadow-md"
              @mouseenter="highlightCustomer(index)"
              @mouseleave="resetHighlight()"
            >
              <div class="flex items-center justify-between">
                <div class="flex items-center flex-1 min-w-0">
                  <div class="relative">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mr-3 shadow-sm">
                      <span class="text-sm font-bold text-blue-700">{{ index + 1 }}</span>
                    </div>
                    <!-- Rank Badge -->
                    <div class="absolute -top-1 -right-1 w-5 h-5 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-full flex items-center justify-center shadow-sm">
                      <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                      </svg>
                    </div>
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="font-semibold text-gray-900 truncate max-w-32 group-hover:text-blue-700 transition-colors duration-200">
                      {{ customer.name }}
                    </div>
                    <div class="text-sm text-gray-500 flex items-center">
                      <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                      </svg>
                      {{ customer.expedition_count }} expeditions
                    </div>
                  </div>
                </div>
                <div class="text-right ml-3">
                  <div class="font-bold text-lg text-gray-900 group-hover:text-blue-700 transition-colors duration-200">
                    {{ formatCurrency(customer.total_sales) }}
                  </div>
                  <div class="text-sm text-gray-500 flex items-center justify-end">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    {{ customer.percentage }}% of total
                  </div>
                </div>
              </div>
              
              <!-- Progress Bar -->
              <div class="mt-3 w-full bg-gray-200 rounded-full h-2">
                <div 
                  class="h-2 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-full transition-all duration-300"
                  :style="{ width: customer.percentage + '%' }"
                ></div>
              </div>
              
              <!-- Rank Info -->
              <div class="mt-2 text-xs text-gray-500 text-center">
                {{ index + 1 }}{{ getOrdinalSuffix(index + 1) }} highest revenue customer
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

interface CustomerData {
  name: string
  total_sales: number
  expedition_count: number
  percentage: number
}

interface Props {
  data: CustomerData[]
  loading: boolean
}

const props = defineProps<Props>()

const chartRef = ref<HTMLCanvasElement>()
let chart: Chart | null = null

const chartData = computed(() => {
  if (!props.data) return []
  return props.data
})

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

const highlightCustomer = (index: number) => {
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
  
  // Sort data by sales descending for chart
  const sortedData = [...chartData.value].sort((a, b) => b.total_sales - a.total_sales)
  
  chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: sortedData.map(item => item.name.length > 15 ? item.name.substring(0, 15) + '...' : item.name),
      datasets: [
        {
          label: 'Total Sales',
          data: sortedData.map(item => item.total_sales),
          backgroundColor: 'rgba(59, 130, 246, 0.9)',
          borderColor: 'rgba(59, 130, 246, 1)',
          borderWidth: 2,
          borderRadius: 8,
          borderSkipped: false,
          hoverBackgroundColor: 'rgba(59, 130, 246, 1)',
          hoverBorderColor: 'rgba(59, 130, 246, 1)',
          hoverBorderWidth: 3
        }
      ]
    },
    options: {
      indexAxis: 'y' as const,
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 1000,
        easing: 'easeInOutQuart' as any,
        onProgress: function(animation) {
          const chart = animation.chart
          const ctx = chart.ctx
          const dataset = chart.data.datasets[0]
          const meta = chart.getDatasetMeta(0)
          
          meta.data.forEach((bar, index) => {
            const data = dataset.data[index]
            const value = data as number
            const formattedValue = new Intl.NumberFormat('id-ID', {
              style: 'currency',
              currency: 'IDR',
              notation: 'compact',
              maximumFractionDigits: 1
            }).format(value)
            
            ctx.save()
            ctx.textAlign = 'left'
            ctx.textBaseline = 'middle'
            ctx.font = '11px Inter, sans-serif'
            ctx.fillStyle = '#374151'
            
            const barX = bar.x + 10
            const barY = bar.y
            ctx.fillText(formattedValue, barX, barY)
            ctx.restore()
          })
        }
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
              const customer = sortedData[context[0].dataIndex]
              return `👤 ${customer.name}`
            },
            label: function(context) {
              const value = context.parsed.x
              const customer = sortedData[context.dataIndex]
              return [
                `💰 Sales: ${formatCurrency(value)}`,
                `📊 Percentage: ${customer.percentage}%`,
                `📦 Expeditions: ${customer.expedition_count}`,
                `🏆 Rank: ${context.dataIndex + 1}${getOrdinalSuffix(context.dataIndex + 1)} highest`
              ]
            },
            afterBody: function(context) {
              const customer = sortedData[context[0].dataIndex]
              const totalSales = sortedData.reduce((sum, c) => sum + c.total_sales, 0)
              const avgSales = totalSales / sortedData.length
              
              return [
                '',
                `📈 Performance: ${customer.total_sales > avgSales ? 'Above average' : 'Below average'}`,
                `💡 ${customer.total_sales > totalSales * 0.2 ? 'Major revenue contributor' : 'Minor revenue contributor'}`
              ]
            }
          }
        }
      },
      scales: {
        x: {
          display: true,
          grid: {
            display: true,
            color: 'rgba(229, 231, 235, 0.5)',
            lineWidth: 1
          },
          ticks: {
            font: {
              family: 'Inter, sans-serif',
              size: 12
            },
            color: '#6B7280',
            callback: function(value) {
              return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                notation: 'compact',
                maximumFractionDigits: 1
              }).format(value as number)
            }
          },
          title: {
            display: true,
            text: 'Sales Amount (IDR)',
            font: {
              family: 'Inter, sans-serif',
              size: 14,
              weight: '600'
            },
            color: '#374151',
            padding: { top: 10 }
          }
        },
        y: {
          display: true,
          grid: {
            display: false
          },
          ticks: {
            font: {
              family: 'Inter, sans-serif',
              size: 12
            },
            color: '#6B7280'
          },
          title: {
            display: true,
            text: 'Customers',
            font: {
              family: 'Inter, sans-serif',
              size: 14,
              weight: '600'
            },
            color: '#374151',
            padding: { bottom: 10 }
          }
        }
      }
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

<template>
  <div class="relative">
    <!-- Enhanced Loading State -->
    <div v-if="loading" class="absolute inset-0 bg-gradient-to-br from-white/90 to-gray-50/90 backdrop-blur-sm flex items-center justify-center z-10 rounded-lg">
      <div class="text-center">
        <div class="relative">
          <div class="w-16 h-16 border-4 border-indigo-200 rounded-full animate-spin"></div>
          <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-8 h-8 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
        </div>
        <p class="mt-3 text-sm font-medium text-indigo-600">Loading chart data...</p>
      </div>
    </div>
    
    <!-- Enhanced Empty State -->
    <div v-if="!loading && (!chartData || chartData.length === 0)" class="text-center py-12">
      <div class="relative">
        <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
          <svg class="w-10 h-10 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
          </svg>
        </div>
        <div class="absolute -top-1 -right-1 w-6 h-6 bg-red-100 border-2 border-red-200 rounded-full flex items-center justify-center">
          <svg class="w-3 h-3 text-red-500" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
          </svg>
        </div>
      </div>
      <h3 class="text-lg font-semibold text-gray-700 mb-2">No Data Available</h3>
      <p class="text-gray-500 mb-4">There's no data to display for the selected period.</p>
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
      <div class="mb-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-100">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="p-2 bg-blue-100 rounded-lg">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
              </svg>
            </div>
            <div>
              <h4 class="text-sm font-semibold text-blue-900">Chart Overview</h4>
              <p class="text-xs text-blue-600">{{ chartData.length }} data points available</p>
            </div>
          </div>
          <div class="flex items-center space-x-4 text-xs">
            <div class="flex items-center space-x-2">
              <div class="w-3 h-3 bg-green-500 rounded-full"></div>
              <span class="text-green-700">Sales</span>
            </div>
            <div class="flex items-center space-x-2">
              <div class="w-3 h-3 bg-red-500 rounded-full"></div>
              <span class="text-red-700">Cost</span>
            </div>
          </div>
        </div>
      </div>
      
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
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick, computed } from 'vue'
import Chart from 'chart.js/auto'

interface ChartData {
  [key: string]: {
    sales: number
    cost: number
  }
}

interface Props {
  data: ChartData
  loading: boolean
  period: string
}

const props = defineProps<Props>()

const chartRef = ref<HTMLCanvasElement>()
let chart: Chart | null = null

const chartData = computed(() => {
  if (!props.data) return []
  
  console.log('CostVsSalesChart - Raw data:', props.data)
  console.log('CostVsSalesChart - Period:', props.period)
  
  const sortedData = Object.entries(props.data).sort(([a], [b]) => a.localeCompare(b))
  
  return sortedData.map(([period, data]) => {
    const formattedPeriod = formatPeriod(period)
    console.log('CostVsSalesChart - Formatting period:', period, '->', formattedPeriod)
    
    return {
      period: formattedPeriod,
      sales: data.sales,
      cost: data.cost
    }
  })
})

const formatPeriod = (period: string) => {
  if (!period) return 'Unknown'
  
  try {
    if (props.period === 'month' || props.period === 'select_month') {
      // Handle format like "2025-01" or "2025-1"
      const parts = period.split('-')
      if (parts.length === 2) {
        const year = parseInt(parts[0])
        const month = parseInt(parts[1])
        
        if (!isNaN(year) && !isNaN(month) && month >= 1 && month <= 12) {
          const date = new Date(year, month - 1)
          return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' })
        }
      }
    }
    
    // Fallback: try to parse as regular date
    const date = new Date(period)
    if (!isNaN(date.getTime())) {
      return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' })
    }
    
    // If all else fails, return the original period
    return period
  } catch (error) {
    console.warn('Error formatting period:', period, error)
    return period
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
    type: 'bar',
    data: {
      labels: chartData.value.map(item => item.period),
      datasets: [
        {
          label: 'Sales',
          data: chartData.value.map(item => item.sales),
          backgroundColor: 'rgba(34, 197, 94, 0.9)',
          borderColor: 'rgba(34, 197, 94, 1)',
          borderWidth: 2,
          borderRadius: 8,
          borderSkipped: false,
          yAxisID: 'y',
          hoverBackgroundColor: 'rgba(34, 197, 94, 1)',
          hoverBorderColor: 'rgba(34, 197, 94, 1)',
          hoverBorderWidth: 3
        },
        {
          label: 'Cost',
          data: chartData.value.map(item => item.cost),
          backgroundColor: 'rgba(239, 68, 68, 0.9)',
          borderColor: 'rgba(239, 68, 68, 1)',
          borderWidth: 2,
          borderRadius: 8,
          borderSkipped: false,
          yAxisID: 'y',
          hoverBackgroundColor: 'rgba(239, 68, 68, 1)',
          hoverBorderColor: 'rgba(239, 68, 68, 1)',
          hoverBorderWidth: 3
        }
      ]
    },
    options: {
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
            ctx.textAlign = 'center'
            ctx.textBaseline = 'bottom'
            ctx.font = '12px Inter, sans-serif'
            ctx.fillStyle = '#374151'
            
            const barX = bar.x
            const barY = bar.y - 5
            ctx.fillText(formattedValue, barX, barY)
            ctx.restore()
          })
        }
      },
      interaction: {
        mode: 'index' as const,
        intersect: false,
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
            color: '#6B7280'
          },
          title: {
            display: true,
            text: props.period === 'month' ? 'Month' : 'Year',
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
          type: 'linear' as const,
          display: true,
          position: 'left' as const,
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
            text: 'Amount (IDR)',
            font: {
              family: 'Inter, sans-serif',
              size: 14,
              weight: '600'
            },
            color: '#374151',
            padding: { bottom: 10 }
          }
        }
      },
      plugins: {
        legend: {
          position: 'top' as const,
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            padding: 20,
            font: {
              family: 'Inter, sans-serif',
              size: 13,
              weight: '500'
            },
            color: '#374151'
          }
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
              return `📅 ${context[0].label}`
            },
            label: function(context) {
              const label = context.dataset.label || ''
              const value = context.parsed.y
              const icon = label === 'Sales' ? '💰' : '💸'
              return `${icon} ${label}: ${new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
              }).format(value)}`
            },
            afterBody: function(context) {
              const salesData = context.find(item => item.datasetIndex === 0)?.parsed.y || 0
              const costData = context.find(item => item.datasetIndex === 1)?.parsed.y || 0
              const profit = salesData - costData
              const profitMargin = salesData > 0 ? (profit / salesData) * 100 : 0
              
              return [
                '',
                `📊 Profit: ${new Intl.NumberFormat('id-ID', {
                  style: 'currency',
                  currency: 'IDR',
                  minimumFractionDigits: 0
                }).format(profit)}`,
                `📈 Margin: ${profitMargin.toFixed(1)}%`
              ]
            }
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
watch(() => props.period, updateChart)

onMounted(() => {
  updateChart()
})
</script>

<template>
  <AppLayout title="Report Book">
    <div class="space-y-6 p-5">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Report Book</h1>
          <p class="text-muted-foreground">Full list of expeditions with export</p>
        </div>
        <div class="flex items-center gap-2">
          <Button variant="outline" @click="goBack">
            <Icon name="arrow-left" class="h-4 w-4 mr-2" /> Back
          </Button>
          <Button @click="exportToExcel">
            <Icon name="download" class="h-4 w-4 mr-2" /> Export to Excel
          </Button>
          <Button v-if="!isExcelJSAvailable" variant="outline" @click="showExcelJSInfo" class="bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100">
            <Icon name="info" class="h-4 w-4 mr-2" /> Install ExcelJS
          </Button>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-auto max-h-[70vh]">
          <table class="min-w-full text-sm">
            <thead class="bg-green-600 text-white sticky top-0 z-10">
              <tr>
                <th class="p-2 border">No. Referensi</th>
                <th class="p-2 border">Tgl Perjalanan</th>
                <th class="p-2 border">Origin</th>
                <th class="p-2 border">Destinasi</th>
                <th class="p-2 border">Rute</th>
                <th class="p-2 border">Moda</th>
                <th class="p-2 border">Customer</th>
                <th class="p-2 border">ETA (hari)</th>
                <th class="p-2 border">ETA (tanggal)</th>
                <th class="p-2 border">Driver</th>
                <th class="p-2 border">Pendapatan</th>
                <th class="p-2 border">Uang Jalan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, index) in props.expeditions" :key="row.id" class="odd:bg-white even:bg-gray-50">
                <td class="p-2 border">{{ index + 1 }}</td>
                <td class="p-2 border">{{ formatDate(row.etd) }}</td>
                <td class="p-2 border">{{ row.origin }}</td>
                <td class="p-2 border">{{ row.destination }}</td>
                <td class="p-2 border">{{ row.route?.name || '-' }}</td>
                <td class="p-2 border">{{ row.route?.moda || '-' }}</td>
                <td class="p-2 border">{{ row.customer?.name || '-' }}</td>
                <td class="p-2 border">{{ diffDays(row.etd, row.eta) }}</td>
                <td class="p-2 border">{{ formatDate(row.eta) }}</td>
                <td class="p-2 border">{{ row.driver?.name || '-' }}</td>
                <td class="p-2 border">{{ formatCurrencyLocal(getSalesAmount(row)) }}</td>
                <td class="p-2 border">{{ formatCurrencyLocal(getTotalCost(row)) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import Button from '@/components/ui/button/Button.vue'
import Icon from '@/components/Icon.vue'
import { router } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'
// eslint-disable-next-line @typescript-eslint/ban-ts-comment
// @ts-ignore - types provided via @types/xlsx in bundler env
import * as XLSX from 'xlsx'

// Alternative: ExcelJS for better styling support
const ExcelJS = ref<any>(null)
const isExcelJSAvailable = ref(false)

// Try to detect ExcelJS availability
const detectExcelJS = async () => {
  try {
    // Try to dynamically import ExcelJS
    const exceljsModule = await import('exceljs')
    ExcelJS.value = exceljsModule.default || exceljsModule
    isExcelJSAvailable.value = true
    console.log('ExcelJS loaded successfully:', !!ExcelJS.value)
  } catch (e) {
    console.log('ExcelJS not available, using XLSX fallback')
    isExcelJSAvailable.value = false
  }
}

// Initialize ExcelJS detection on component mount
onMounted(() => {
  detectExcelJS()
  // Debug info
  console.log('Component mounted, checking ExcelJS availability...')
  setTimeout(() => {
    console.log('ExcelJS Status:', {
      isAvailable: isExcelJSAvailable.value,
      hasObject: !!ExcelJS.value,
      ExcelJS: ExcelJS.value
    })
  }, 1000)
})

interface Expedition {
  id: number
  order_number: string
  expedition_type: 'vendor' | 'fleet'
  origin: string
  destination: string
  etd: string
  eta: string
  route?: { name?: string; moda?: string }
  driver?: { name?: string }
  customer?: { name?: string }
  consignee?: { company?: string }
  vendor_costs?: { sales_amount?: number; vendor_cost?: number; deposit_cost?: number; other_cost?: number }
  fleet_costs?: { sales_amount?: number; transportation_cost?: number; fuel_cost?: number; tolling_cost?: number; port_cost?: number; insurance_cost?: number; driver_cost?: number; deposit_cost?: number; other_cost?: number }
  sales_amount?: number
  total_cost?: number
}

interface Props { expeditions: Expedition[] }
const props = defineProps<Props>()

const goBack = () => router.visit(route('expeditions.index'))

const showExcelJSInfo = () => {
  alert(`Untuk mendapatkan styling Excel yang lebih baik, install ExcelJS:

1. Install package:
   npm install exceljs

2. Restart development server

3. Export Excel akan otomatis menggunakan ExcelJS dengan styling lengkap:
   - Header hijau dengan text putih
   - Border dan alignment yang rapi
   - Column widths yang proporsional

Debug Info:
- ExcelJS Available: ${isExcelJSAvailable.value}
- ExcelJS Object: ${!!ExcelJS.value}`)
}

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const month = (date.getMonth() + 1).toString().padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

const getSalesAmount = (e: Expedition) => {
  if (e.expedition_type === 'vendor' && e.vendor_costs?.sales_amount) return e.vendor_costs.sales_amount
  if (e.expedition_type === 'fleet' && e.fleet_costs?.sales_amount) return e.fleet_costs.sales_amount
  return e.sales_amount || 0
}

const getTotalCost = (e: Expedition) => {
  if (e.expedition_type === 'vendor') {
    const vc = e.vendor_costs
    if (!vc) return e.total_cost || 0
    return (vc.vendor_cost || 0) + (vc.deposit_cost || 0) + (vc.other_cost || 0)
  }
  const fc = e.fleet_costs
  if (!fc) return e.total_cost || 0
  return (fc.transportation_cost || 0) + (fc.fuel_cost || 0) + (fc.tolling_cost || 0) + (fc.port_cost || 0) + (fc.insurance_cost || 0) + (fc.driver_cost || 0) + (fc.deposit_cost || 0) + (fc.other_cost || 0)
}

const diffDays = (etd: string, eta: string) => {
  if (!etd || !eta) return 0
  const d1 = new Date(etd); d1.setHours(0,0,0,0)
  const d2 = new Date(eta); d2.setHours(0,0,0,0)
  const msPerDay = 24 * 60 * 60 * 1000
  const diff = Math.round((d2.getTime() - d1.getTime()) / msPerDay)
  return diff < 0 ? 0 : Math.max(1, diff + 1)
}

const formatCurrencyLocal = (amount: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount)
}

const exportToExcel = () => {
  const data = props.expeditions.map((e, index) => ({
    'No. Referensi': index + 1,
    'Tgl Perjalanan': formatDate(e.etd),
    'Origin': e.origin,
    'Destinasi': e.destination,
    'Rute': e.route?.name || '-',
    'Moda': e.route?.moda || '-',
    'Customer': e.customer?.name || '-',
    'ETA (hari)': diffDays(e.etd, e.eta),
    'ETA (tanggal)': formatDate(e.eta),
    'Driver': e.driver?.name || '-',
    'Pendapatan': getSalesAmount(e),
    'Uang Jalan': getTotalCost(e),
  }))
  
  // Try ExcelJS first if available, otherwise fallback to XLSX
  if (isExcelJSAvailable.value && ExcelJS.value) {
    exportWithExcelJS(data)
  } else {
    exportWithXLSX(data)
  }
}

// ExcelJS export function with full styling support
const exportWithExcelJS = async (data: any[]) => {
  try {
    const workbook = new ExcelJS.value.Workbook()
    const worksheet = workbook.addWorksheet('Report')
    
    // Define headers
    const headers = [
      'No. Referensi', 'Tgl Perjalanan', 'Origin', 'Destinasi', 'Rute', 'Moda',
      'Customer', 'ETA (hari)', 'ETA (tanggal)', 'Driver', 'Pendapatan', 'Uang Jalan'
    ]
    
    // Add header row with styling
    const headerRow = worksheet.addRow(headers)
    headerRow.eachCell((cell: any) => {
      cell.fill = {
        type: 'pattern',
        pattern: 'solid',
        fgColor: { argb: 'FF4CAF50' } // Green background
      }
      cell.font = {
        bold: true,
        color: { argb: 'FFFFFFFF' } // White text
      }
      cell.alignment = {
        horizontal: 'center',
        vertical: 'middle'
      }
      cell.border = {
        top: { style: 'thin', color: { argb: 'FFFFFFFF' } },
        bottom: { style: 'thin', color: { argb: 'FFFFFFFF' } },
        left: { style: 'thin', color: { argb: 'FFFFFFFF' } },
        right: { style: 'thin', color: { argb: 'FFFFFFFF' } }
      }
    })
    
    // Add data rows
    data.forEach(row => {
      worksheet.addRow(Object.values(row))
    })
    
    // Set column widths
    const columnWidths = [12, 15, 20, 20, 25, 15, 25, 12, 15, 20, 18, 18]
    columnWidths.forEach((width, index) => {
      worksheet.getColumn(index + 1).width = width
    })
    
    // Auto-fit columns
    worksheet.columns.forEach((column: any) => {
      column.alignment = { vertical: 'middle' }
    })
    
    // Save file
    const buffer = await workbook.xlsx.writeBuffer()
    const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `expeditions-report-${new Date().toISOString().slice(0,10)}.xlsx`
    a.click()
    window.URL.revokeObjectURL(url)
    
    alert('Excel exported successfully with ExcelJS! Header should now be green with white text.')
    
  } catch (error) {
    console.error('ExcelJS export failed:', error)
    alert('ExcelJS export failed, falling back to XLSX...')
    exportWithXLSX(data)
  }
}

// XLSX fallback export function
const exportWithXLSX = (data: any[]) => {
  const worksheet = XLSX.utils.json_to_sheet(data)
  
  // Set column widths
  const columnWidths = [
    { wch: 12 }, // No. Referensi
    { wch: 15 }, // Tgl Perjalanan
    { wch: 20 }, // Origin
    { wch: 20 }, // Destinasi
    { wch: 25 }, // Rute
    { wch: 15 }, // Moda
    { wch: 25 }, // Customer
    { wch: 12 }, // ETA (hari)
    { wch: 15 }, // ETA (tanggal)
    { wch: 20 }, // Driver
    { wch: 18 }, // Pendapatan
    { wch: 18 }, // Uang Jalan
  ]
  worksheet['!cols'] = columnWidths
  
  // Try basic styling for header row
  try {
    const range = XLSX.utils.decode_range(worksheet['!ref'] || 'A1')
    for (let col = range.s.c; col <= range.e.c; col++) {
      const cellAddress = XLSX.utils.encode_cell({ r: 0, c: col })
      if (!worksheet[cellAddress]) {
        worksheet[cellAddress] = { v: '', t: 's' }
      }
      // Try to apply basic styling
      worksheet[cellAddress].s = {
        font: { bold: true }
      }
    }
  } catch (stylingError) {
    console.log('XLSX styling failed')
  }
  
  const workbook = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(workbook, worksheet, 'Report')
  XLSX.writeFile(workbook, `expeditions-report-${new Date().toISOString().slice(0,10)}.xlsx`)
  
  alert('Excel exported successfully with XLSX! Note: Header styling may not appear due to XLSX version limitations.')
}
</script>

<style scoped>
table { width: 100%; }
th, td { padding: 0.5rem; text-align: left; }
</style>



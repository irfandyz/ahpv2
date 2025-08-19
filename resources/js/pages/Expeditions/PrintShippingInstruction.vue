<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Print Header -->
    <div class="bg-white border-b border-gray-200 px-6 py-4 sticky top-0 z-10">
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
          <button 
            @click="goBack" 
            class="flex items-center text-gray-600 hover:text-gray-900 transition-colors"
          >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Expeditions
          </button>
          <div class="h-6 w-px bg-gray-300"></div>
          <h1 class="text-xl font-semibold text-gray-900">Shipping Instruction - {{ expedition?.order_number }}</h1>
        </div>
        
        <div class="flex items-center space-x-3">
          <Button 
            @click="printDocument" 
            class="bg-blue-600 hover:bg-blue-700 text-white flex items-center"
          >
            <Icon name="printer" class="mr-2 h-4 w-4" />
            Print
          </Button>
        </div>
      </div>
    </div>

    <!-- Print Content -->
    <div class="">
      <div v-if="expedition" class="bg-white rounded-lg shadow-sm">
        <ShippingInstructionPrint :expedition="expedition" />
      </div>
      
      <div v-else class="text-center py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
        <p class="text-gray-600">Loading expedition data...</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import Button from '@/components/ui/button/Button.vue'
import Icon from '@/components/Icon.vue'
import ShippingInstructionPrint from '@/components/ShippingInstructionPrint.vue'

interface Expedition {
  id: number
  order_number: string
  input_date: string
  etd: string
  origin: string
  destination: string
  eta: string
  customer?: {
    id: number
    name: string
    address?: string
    phone?: string
    pic_phone?: string
    email?: string
  }
  consignee?: {
    id: number
    company: string
    address?: string
    phone?: string
    email?: string
  }
  driver?: {
    id: number
    name: string
  }
  vendor?: {
    id: number
    company: string
    pic?: string
  }
  user?: {
    id: number
    name: string
    signature?: string
  }
  expedition_goods?: {
    good_details?: {
      id: number
      name: string
      quantity: string
      unit: string
      dimension?: string
      remark?: string
    }[]
    special_instruction?: string
    total_goods?: number
    gross_weight?: number
    dimension_total?: number
  }
}

interface Props {
  expedition?: Expedition
}

const props = defineProps<Props>()

const expedition = ref<Expedition | undefined>(props.expedition)
const isDownloading = ref(false)

onMounted(() => {
  // If expedition data is not passed as props, try to get it from the current page
  if (!expedition.value) {
    // You can implement API call here to fetch expedition data
    // For now, we'll use the props
    expedition.value = props.expedition
  }
})

const goBack = () => {
  router.visit(route('expeditions.index'))
}

const printDocument = () => {
  // Hide the print header before printing
  const printHeader = document.querySelector('.sticky.top-0')
  if (printHeader) {
    printHeader.classList.add('hidden')
  }
  
  // Print the document
  window.print()
  
  // Show the header again after printing
  if (printHeader) {
    printHeader.classList.remove('hidden')
  }
}

const downloadPDF = async () => {
  if (!expedition.value) return
  
  isDownloading.value = true
  
  try {
    // For now, we'll use a simple approach
    // In a real implementation, you might want to use a library like jsPDF or html2pdf
    // or make an API call to generate PDF on the backend
    
    // Create a temporary print window and trigger print
    const printWindow = window.open('', '_blank')
    if (printWindow) {
      const content = document.querySelector('.consignment-note-print')?.outerHTML || ''
      
      printWindow.document.write(`
        <html>
          <head>
            <title>Consignment Note - ${expedition.value.order_number}</title>
            <style>
              body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                line-height: 1.6;
              }
              table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 20px 0; 
              }
              th, td { 
                border: 1px solid #ddd; 
                padding: 8px; 
                text-align: left; 
              }
              th { 
                background-color: #f2f2f2; 
              }
              .header { 
                text-align: center; 
                margin-bottom: 30px; 
              }
              .company-info { 
                background-color: #f9f9f9; 
                padding: 15px; 
                margin: 20px 0; 
              }
              .footer { 
                margin-top: 30px; 
                border-top: 1px solid #ddd; 
                padding-top: 20px; 
              }
              @media print { 
                body { margin: 0; } 
              }
            </style>
          </head>
          <body>
            ${content}
          </body>
        </html>
      `)
      
      printWindow.document.close()
      
      // Wait a bit for content to load, then trigger print
      setTimeout(() => {
        printWindow.print()
        printWindow.close()
      }, 500)
    }
  } catch (error) {
    console.error('Error downloading PDF:', error)
    alert('Error generating PDF. Please try printing instead.')
  } finally {
    isDownloading.value = false
  }
}
</script>

<style scoped>
@media print {
  .sticky.top-0 {
    display: none !important;
  }
  
  body {
    margin: 0;
    padding: 0;
  }
  
  .min-h-screen {
    min-height: auto;
  }
  
  .bg-gray-50 {
    background: white;
  }
  
  .p-6 {
    padding: 0;
  }
  
  .rounded-lg {
    border-radius: 0;
  }
  
  .shadow-sm {
    box-shadow: none;
  }
}
</style>

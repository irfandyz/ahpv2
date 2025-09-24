<template>
  <div class="consignment-note-print bg-white w-full ">
    <!-- Header Section -->
    <div class="flex justify-between items-start">
      <!-- Left Side - Company Information -->
      <div class="flex-1 mr-8">
        <!-- Blue Banner -->
        <div class="header-blue-banner px-4 py-2 rounded-t-lg mb-0">
          <h2 class="text-lg font-bold text-white text-center" style="font-size: 16px;">TMS LOGISTICS</h2>
        </div>
        
        <!-- Logo and Company Name -->
         <div class="w-full flex justify-center">
           <img src="/assets/images/logo/logo.png" alt="Logo" class="w-50">
         </div>
        <div class="header-yellow-section rounded-b-lg mb-4">
          <p class="text-center text-sm font-semibold text-blue-600 mt-4">TMS (Transportation Management System)</p>
          <p class="text-center text-sm ">Jl. Raya Mabes Hankam No.41 RT07/RW002</p>
          <p class="text-center text-sm ">Jati Rahayu, Cipinang - Jakarta Timur 13890</p>
          <div class="flex justify-between px-4 py-1">
            <p class="text-center text-sm font-semibold text-blue-600">info@arkadaya.com</p>
            <p class="text-center text-sm font-semibold text-blue-600">www.arkadayalogistics.com</p>
          </div>
        </div>
      </div>
      
      <!-- Right Side - Document Title and Basic Info -->
      <div class="flex-1">
        <h1 class="text-xl font-bold text-gray-900 mb-4 text-center" style="font-size: 14px;">
          CONSIGNMENT NOTE / SURAT JALAN (CN) <br>
            NO: CN-{{ expedition?.id ? String((expedition.id*8)+2).padStart(8, '0') : '________' }}
        </h1>
        
        <!-- Shipper and Consignee -->
        <div class="space-y-3">
          <div>
            <div class="border border-gray-300 rounded px-3 py-2 min-w-[250px] min-h-[50px]">
              <label class="block text-sm font-bold text-gray-700 mb-1">Shipper / Pengirim:</label>
              <div v-if="expedition?.customer" class="text-sm">
                <div class="flex justify-between mt-2">
                  <p class="font-medium">{{ expedition.customer.name }}</p>
                  <p class="text-gray-600">{{ expedition.customer.pic_name || 'N/A' }}</p>
                </div>
                <div class="flex justify-between">
                  <p class="text-gray-600">{{ expedition.customer.address || 'Address not specified' }}</p>
                  <p class="text-gray-600">{{ expedition.customer.pic_phone || 'N/A' }}</p>
                </div>
              </div>
              <div v-else class="text-gray-400 italic">Shipper details</div>
            </div>
          </div>
          
          <div>
            <div class="border border-gray-300 rounded px-3 py-2 min-w-[250px] min-h-[50px]">
              <label class="block text-sm font-bold text-gray-700 mb-1">Consignee / Penerima:</label>
              <div v-if="expedition?.consignee" class="text-sm">
                <div class="flex justify-between mt-2">
                  <p class="font-medium">{{ expedition.consignee.company }}</p>
                  <p class="text-gray-600">{{ expedition.consignee.email || 'N/A' }}</p>
                </div>
                <div class="flex justify-between">
                  <p class="text-gray-600">{{ expedition.consignee.address || 'Address not specified' }}</p>
                  <p class="text-gray-600">{{ expedition.consignee.phone || 'N/A' }}</p>
                </div>
              </div>
              <div v-else class="text-gray-400 italic">Consignee details</div>
            </div>
          </div>
        </div>
      </div>
    </div>


    <!-- Goods Details Table -->
    <div class="">
        <table class="w-full border-2 border-gray-300">
          <thead class="bg-gray-100">
            <tr>
              <th class="border border-gray-300  text-left font-semibold text-gray-700" >
                Description / Deskripsi Barang
              </th>
              <th class="border border-gray-300  text-left font-semibold text-gray-700" >
                Quantity / Jumlah
              </th>
              <th class="border border-gray-300  text-left font-semibold text-gray-700" >
                Unit of Measurement / Satuan
              </th>
              <th class="border border-gray-300  text-left font-semibold text-gray-700" >
                Dimension / Dimensi (LxWxH in cm)
              </th>
              <th class="border border-gray-300  text-left font-semibold text-gray-700" >
                Remarks / Keterangan
              </th>
            </tr>
          </thead>
          <tbody>
            <!-- Dynamic goods data from database -->
            <template v-if="expedition?.expedition_goods?.good_details && expedition.expedition_goods.good_details.length > 0">
              <tr 
                v-for="good in expedition.expedition_goods.good_details" 
                :key="good.id"
                class="border-b border-gray-200"
              >
                                 <td class="border border-gray-300 h-2">
                   <div class="text-sm">{{ good.name || 'N/A' }}</div>
                 </td>
                 <td class="border border-gray-300 h-2">
                   <div class="text-sm">{{ good.quantity > calculateVolume(good) ? good.quantity : calculateVolume(good) || 'N/A' }}</div>
                 </td>
                 <td class="border border-gray-300 h-2">
                   <div class="text-sm">{{ good.unit || 'N/A' }}</div>
                 </td>
                 <td class="border border-gray-300 h-2">
                   <div class="text-sm">
                     {{ good.length ? `${good.length} x ${good.width} x ${good.height}` : 'N/A' }}
                   </div>
                 </td>
                 <td class="border border-gray-300 h-2">
                   <div class="text-sm">{{ good.remark || 'N/A' }}</div>
                 </td>
              </tr>
            </template>
            
            <!-- Fallback row if no goods data -->
            <tr v-else class="border-b border-gray-200">
                           <td class="border border-gray-300 min-h-[30px]">
               <div class="text-sm text-gray-400 italic">No goods data available</div>
             </td>
             <td class="border border-gray-300 min-h-[30px]">
               <div class="text-sm text-gray-400 italic">-</div>
             </td>
             <td class="border border-gray-300 min-h-[30px]">
               <div class="text-sm text-gray-400 italic">-</div>
             </td>
             <td class="border border-gray-300 min-h-[30px]">
               <div class="text-sm text-gray-400 italic">-</div>
             </td>
             <td class="border border-gray-300 min-h-[30px]">
               <div class="text-sm text-gray-400 italic">-</div>
             </td>
            </tr>
          </tbody>
        </table>
    </div>

    <!-- Summary and Special Instructions -->
    <div class="flex gap-4">
      <!-- Left Side - Special Instructions -->
      <div class="flex-1">
        <div class="border-2 border-gray-300 rounded px-4 py-3 ">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            Special Instructions / Instruksi khusus:
          </label>
          <p v-if="expedition?.expedition_goods?.special_instruction" class="text-sm text-gray-900">
            {{ expedition.expedition_goods.special_instruction }}
          </p>
          <p v-else class="text-sm text-gray-400 italic">No special instructions available</p>
        </div>
      </div>
      
      <!-- Right Side - Summary Totals -->
      <div class="flex-1">
        <div class="flex justify-between">
          <div class="items-center">
            <label class="text-sm text-sm ">Total Colly</label>
            <div class="border border-gray-300 rounded px-5 py-5 min-w-[60px] text-center mr-2">
              <span class="text-gray-900">{{ expedition?.expedition_goods?.total_goods || 0 }}</span>
              <span class="text-sm text-gray-600"> C</span>
            </div>
          </div>
          
          <div class="items-center">
            <label class="text-sm text-sm text-gray-700 w-24 ">Total Weight</label>
            <div class="border border-gray-300 rounded px-5 py-5 min-w-[60px] text-center mr-2">
              <span class="text-gray-900">{{ expedition?.expedition_goods?.gross_weight || 0 }}</span>
              <span class="text-sm text-gray-600"> kg</span>
            </div>
          </div>
          
          <div class="items-center">
            <label class="text-sm text-sm text-gray-700 w-24">Total Volume</label>
            <br>
            <div class="border border-gray-300 rounded px-5 py-5 min-w-[60px] text-center mr-2">
              <span class="text-gray-900">{{ expedition?.expedition_goods?.dimension_total || 0 }}</span>
              <span class="text-sm text-gray-600"> CBM</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Signatures Section -->
    <div class="mb-2">
      <div class="grid grid-cols-4 gap-5">
        <!-- Shipper -->
        <div class="text-center">
          <h4 class="font-semibold text-gray-700">Shipper / Pengirim</h4>
          <div class="border-2 border-gray-300 rounded px-3 py-8 min-h-[30px] ">
            <p class="text-gray-400 text-sm">Signature</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Name</p>  
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Date</p>
          </div>
        </div>
        
        <!-- Issuer -->
        <div class="text-center">
          <h4 class="font-semibold text-gray-700">Issuer / Pembuat CN (AHP)</h4>
          <div class="border-2 border-gray-300 rounded px-3 py-8 min-h-[30px]">
            <p class="text-gray-400 text-sm">Signature</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Name</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Date</p>
          </div>
        </div>
        
        <!-- Transporter -->
        <div class="text-center">
          <h4 class="font-semibold text-gray-700">Transporter / Pengangkut</h4>
          <div class="border-2 border-gray-300 rounded px-3 py-8 min-h-[30px]">
            <p class="text-gray-400 text-sm">Signature</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Name</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Date</p>
          </div>
        </div>
        
        <!-- Consignee -->
        <div class="text-center">
          <h4 class="font-semibold text-gray-700">Consignee / Penerima</h4>
          <div class="border-2 border-gray-300 rounded px-3 py-8 min-h-[30px]">
            <p class="text-gray-400 text-sm">Signature</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Name</p>
          </div>
          <div class="border border-gray-300 rounded px-3 py-1 text-left">
            <p class="text-xs text-gray-400 italic">Date</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="border-gray-300">
      <div class="flex justify-between">
        <div class="text-center">
          <div class="flex gap-4 text-xs">
            <div class="flex items-center">
              <div class="w-4 h-4 bg-white border-2 border-gray-400 rounded mr-2"></div>
              <span>White / Putih - Shipper / Pengirim</span>
            </div>
            <div class="flex items-center">
              <div class="w-4 h-4 bg-red-200 border-2 border-red-400 rounded mr-2"></div>
              <span>Red / Merah - Accounting / Akunting AHP</span>
            </div>
            <div class="flex items-center">
              <div class="w-4 h-4 bg-green-200 border-2 border-green-400 rounded mr-2"></div>
              <span>Green / Hijau - Transporter / Pengangkut</span>
            </div>
            <div class="flex items-center">
              <div class="w-4 h-4 bg-yellow-200 border-2 border-yellow-400 rounded mr-2"></div>
              <span>Yellow / Kuning - Consignee / Penerima</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
interface Expedition {
  id: number
  order_number: string
  input_date: string
  etd: string
  eta: string
  origin: string
  destination: string
  distance: number
  description?: string
  detail_route?: string
  expedition_type: string
  customer?: {
    name: string
    address?: string
    pic_name?: string
    pic_phone?: string
  }
  consignee?: {
    company: string
    address?: string
    phone?: string
    email?: string
  }
  vendor?: {
    company: string
  }
  user?: {
    name: string
  }
  route?: {
    id: number
    name: string
    ratio_cost: number
  }
  expedition_goods?: {
    good_details?: {
      id: number
      name: string
      quantity: string
      unit: string
      length?: number
      width?: number
      height?: number
      remark?: string
      total_volume?: number
      ratio_cost?: number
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

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const month = (date.getMonth() + 1).toString().padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

const calculateVolume = (good: any) => {
  if (good.length && good.width && good.height) {
    const length = parseFloat(good.length) || 0
    const width = parseFloat(good.width) || 0
    const height = parseFloat(good.height) || 0
    const ratioCost = props.expedition?.route?.ratio_cost || 1
    
    const volume = (length * width * height) / ratioCost
    return volume.toFixed(2)
  }
  return '0.00'
}
</script>

<style scoped>
.consignment-note-print {
  font-family: 'Arial', sans-serif;
  line-height: 1.6;
  /* A4 format styling */
  box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
  border-radius: 8px;
}

/* A4 format margins for screen view */
@media screen {
  .consignment-note-print {
    margin: 0.25rem auto;
    max-width: 210mm;
    min-height: 297mm;
  }
}

*{
  font-size: 12px;
}

@media print {
  .consignment-note-print {
    padding: 0;
    margin: 0 auto;
    max-width: 210mm;
    width: 100%;
    /* avoid forcing an extra blank page */
    min-height: auto !important;
    page-break-after: avoid;
  }
  
  body {
    margin: 0;
    padding: 0;
  }
  
  /* Force A4 landscape orientation with smaller margins */
  @page {
    size: A4 portrait;
    margin: 0.5in 0.7in;
  }
}

/* Table styles for better print layout */
table {
  border-collapse: collapse;
  width: 100%;
}

th, td {
  border: 1px solid #d1d5db;
  padding: 0.5rem;
  text-align: left;
  vertical-align: top;
}

/* Ensure proper spacing in print */
@media print {
  .consignment-note-print > * {
    margin-bottom: 1rem;
  }
  
  .consignment-note-print > *:last-child {
    margin-bottom: 0;
  }
  
  /* A4 format margins with smaller padding */
  .consignment-note-print {
    margin: 0 auto !important;
    padding: 0.2in !important;
    max-width: 210mm !important;
    min-height: auto !important;
  }
}

/* Header styling that works in both screen and print */
.header-blue-banner {
  background-color: #1f4fb7 !important; /* blue-600 */
  color: white;
  border: 2px solid #1d4ed8; /* blue-700 for print */
}

.header-yellow-section {
  background-color: #dfa91f !important; /* yellow-400 */
  border: 2px solid #f59e0b; /* yellow-500 for print */
}


/* Print-specific styles to ensure colors appear */
@media print {
  .header-blue-banner {
    background-color: #2563eb !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  
  .header-yellow-section {
    background-color: #fbbf24 !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  
  .truck-icon {
    background-color: #2563eb !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  
  /* Ensure text colors are preserved */
  .text-white {
    color: white !important;
  }
  
  .text-gray-800 {
    color: #1f2937 !important;
  }
  
  /* Landscape optimization */
  .consignment-note-print {
    transform: none !important;
    width: 100% !important;
    max-width: none !important;
  }
  
  /* Optimize table for landscape */
  table {
    font-size: 0.875rem !important;
  }
  
  th, td {
    padding: 0.25rem !important;
  }
  
  /* Reduce margins for landscape */
  .mb-6 {
    margin-bottom: 1rem !important;
  }
  
  .mb-3 {
    margin-bottom: 0.5rem !important;
  }
}
</style>

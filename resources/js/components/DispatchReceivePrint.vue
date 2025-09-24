<template>
  <div class="dispatch-receive-print">
    <!-- Logo -->
    <div class="logo-section">
      <img src="/assets/images/logo/logo.png" alt="TMS (Transportation Management System)" class="header-logo" />
    </div>

    <!-- Title and Number -->
    <div class="print-header">
      <h1 class="document-title">DISPATCH/RECEIVE</h1>
      <div class="document-number">
        No: <span class="number-field">{{ expedition?.id ? String(expedition.id).padStart(8, '0') : '________' }}</span>
      </div>
      <div class="subtitle">DISPATCH TO (dikirim ke) / RECEIVED FROM (terima dari)</div>
      <div class="subtitle small">Strike through irrelevant sections (coret yang tidak perlu)</div>
    </div>

    <!-- Company Information -->
    <div class="section company-info">
      <div class="info-row">
        <span class="label">Company :</span>
        <span class="value">{{ expedition?.consignee?.company || expedition?.customer?.name || '________________' }}</span>
      </div>
      <div class="info-row">
        <span class="label muted">Perusahaan :</span>
      </div>
      <div class="info-row">
        <span class="label">Address :</span>
        <span class="value">{{ expedition?.consignee?.address || expedition?.customer?.address || '________________' }}</span>
      </div>
      <div class="info-row">
        <span class="label muted">Alamat :</span>
      </div>
      <div class="info-row two-col">
        <div>
          <span class="label">PIC :</span>
          <span class="value">{{ expedition?.vendor?.pic || expedition?.driver?.name || '________________' }}</span>
        </div>
        <div>
          <span class="label">Telp :</span>
          <span class="value">{{ expedition?.consignee?.phone || expedition?.customer?.pic_phone || expedition?.customer?.phone || '________________' }}</span>
        </div>
      </div>
    </div>

    <!-- Goods Table -->
    <div class="section">
      <table class="goods-table">
        <thead>
          <tr>
            <th style="width: 8%">No</th>
            <th>Description of Goods<br /><span class="muted">Deskripsi Barang</span></th>
            <th style="width: 18%">Quantity<br /><span class="muted">Jumlah</span></th>
            <th style="width: 24%">Remarks<br /><span class="muted">Keterangan</span></th>
          </tr>
        </thead>
        <tbody>
          <template v-if="hasGoods">
            <tr v-for="(good, index) in expedition!.expedition_goods!.good_details" :key="good.id">
              <td class="text-center">{{ index + 1 }}</td>
              <td>{{ good.name }}</td>
              <td class="text-center">{{ good.quantity }} {{ good.unit }}</td>
              <td>{{ good.remark || '' }}</td>
            </tr>
          </template>
          <tr v-else>
            <td class="text-center">1</td>
            <td>________________</td>
            <td>________________</td>
            <td>________________</td>
          </tr>
          <!-- Add filler rows for print aesthetics -->
          <tr v-for="n in fillerRows" :key="`filler-${n}`">
            <td>&nbsp;</td>
            <td></td>
            <td></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Signatures -->
    <div class="section signatures w-full px-10 py-2">
      <div class="flex justify-between">
        <div class="sig">
          <div class="sig-title">Shipper / Pengirim</div>
          <div class="small-label m-2">Date / Tanggal : {{ expedition?.eta ? formatDate(expedition.eta) : '' }}</div>
          <div class="small-label m-2">Signature / TT : </div>
        </div>

        <div class="sig">
          <div class="sig-title">Receiver / Penerima:</div>
          <div class="small-label m-2">Date / Tanggal : {{ expedition?.etd ? formatDate(expedition.etd) : '' }}</div>
          <div class="small-label m-2">Signature / TT : </div>
        </div>
      </div>
    </div>

    <!-- Paper color legend -->
    <div class="flex justify-between px-10">
      <span>White / Putih (Shipper/Pengirim)</span>
      <span>Yellow / Kuning (Receiver/Penerima)</span>
      <span>Red / Merah (File)</span>
    </div>
  </div>
</template>

<script setup lang="ts">
interface GoodDetail {
  id: number
  name: string
  quantity: string
  unit: string
  remark?: string
}

interface Expedition {
  id: number
  order_number: string
  customer?: { name: string; address?: string; phone?: string; pic_phone?: string }
  consignee?: { company: string; address?: string; phone?: string; email?: string }
  driver?: { name: string; phone?: string }
  vendor?: { company: string; pic?: string; address?: string; phone?: string }
  fleet?: { plate_number: string; description?: string; fleet_type?: { name: string } }
  expedition_goods?: { good_details?: GoodDetail[] }
  etd?: string
  eta?: string
}

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const day = date.getDate().toString().padStart(2, '0')
  const month = (date.getMonth() + 1).toString().padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

interface Props { expedition?: Expedition }
const props = defineProps<Props>()

const expedition = props.expedition
const hasGoods = !!expedition?.expedition_goods?.good_details && (expedition!.expedition_goods!.good_details!.length > 0)

// Ensure table has enough rows for a nice print layout
const fillerRows = Math.max(10 - (hasGoods ? expedition!.expedition_goods!.good_details!.length : 1), 0)
</script>

<style scoped>
.dispatch-receive-print {
  font-family: Arial, Helvetica, sans-serif;
  color: #000;
  max-width: 800px;
  margin: 0 auto;
  padding: 12px;
  font-size: 12px;
}

.logo-section {
  display: flex;
  justify-content: flex-end;
}

.header-logo { width: 180px; }

.print-header { text-align: center; margin-bottom: 12px; }
.document-title { font-weight: 700; letter-spacing: 1px; text-decoration: underline; }
.document-number { margin-top: 6px; text-decoration: underline; }
.subtitle { margin-top: 6px; }
.subtitle.small { font-size: 11px; color: #666; margin-top: 2px; }
.number-field { text-decoration: underline; }

.section { margin-top: 12px; }
/* company-info reserved for potential overrides */
.info-row { display: flex; gap: 8px; margin-bottom: 2px; }
.two-col { justify-content: space-between; }
.label { font-weight: 700; min-width: 90px; }
.label.muted { font-weight: 600; color: #666; }
.value { flex: 1; min-height: 16px; }
.muted { color: #666; font-weight: 500; }

.goods-table { width: 100%; border-collapse: collapse;border: 1px solid #000; }
.goods-table th, .goods-table td {padding: 6px; vertical-align: top; border-left: 1px solid #000; border-right: 1px solid #000; }
.goods-table thead th { background: #f7e84b; }
.text-center { text-align: center; }

.signatures { margin-top: 16px; }
.signatures-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.sig-title { font-weight: 700; margin-bottom: 6px; }
.sig-box { border: 1px solid #000; height: 70px; margin-bottom: 6px; }
.sig-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.small-label { font-size: 11px; color: #333; }
.line { border-bottom: 1px solid #000; height: 18px; }

.legend { margin-top: 10px; display: flex; justify-content: space-between; font-size: 11px; color: #333; }

@media print {
  /* A4 portrait setup */
  @page {
    size: A4 portrait;
    margin: 0.5in 0.7in; /* top/bottom, left/right */
  }

  .dispatch-receive-print {
    padding: 0.2in 0.25in !important; /* extra inner L/R padding */
    margin: 0 auto !important;
    max-width: none !important;
    width: 100% !important;
  }
  /* ensure header color appears on print */
  .goods-table thead th {
    background: #f7e84b !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
}

/* Screen layout: center and A4 portrait proportions */
@media screen {
  .dispatch-receive-print {
    margin: 1rem auto;
    max-width: 210mm;
    min-height: 297mm;
    background: #fff;
    box-shadow: 0 0 10px rgba(0,0,0,0.08);
  }
}
</style>



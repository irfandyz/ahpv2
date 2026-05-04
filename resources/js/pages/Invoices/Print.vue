<script setup lang="ts">
import { onMounted, computed } from 'vue';
import { Head } from '@inertiajs/vue3';

interface OrderCost {
    type: string;
    type_unit?: string;
    vendor_plate_number?: string;
    fleet?: {
        plate_number: string;
    };
}

interface Order {
    id: number;
    order_number: string;
    sales_amount: number;
    origin?: string;
    destination?: string;
    load?: string;
    industry_sector?: { name: string };
    order_costs?: OrderCost[];
}

interface Invoice {
    id: number;
    invoice_number: string;
    date: string;
    customer: { name: string };
    orders: Order[];
}

interface Props {
    invoice: Invoice;
}

const props = defineProps<Props>();

const formatInvoiceDateLong = (date: string) =>
    new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

const formatRowDate = (date: string) => {
    const d = new Date(date);
    const day = d.getDate();
    const mon = d.toLocaleDateString('en-US', { month: 'short' });
    const yr = String(d.getFullYear()).slice(-2);
    return `${day}-${mon}-${yr}`;
};

const getUnitType = (order: Order) => {
    const firstNonEmpty = order.order_costs?.find((c) => !!c.type_unit) ?? order.order_costs?.[0];
    return firstNonEmpty?.type_unit || '';
};

const getPlateNumber = (order: Order) => {
    const vendorCost = order.order_costs?.find((c) => (c.type || '').toLowerCase() === 'vendor');
    if (vendorCost?.vendor_plate_number) return vendorCost.vendor_plate_number;
    const fleetCost = order.order_costs?.find((c) => (c.type || '').toLowerCase() === 'fleet');
    return fleetCost?.fleet?.plate_number || '';
};

const ppnRate = 0.011;
const pphRate = 0.02;

const subtotal = computed(() => props.invoice.orders.reduce((t, o) => t + (o.sales_amount || 0), 0));
const ppnAmount = computed(() => Math.round(subtotal.value * ppnRate));
const pphAmount = computed(() => Math.round(subtotal.value * pphRate));
const totalPayment = computed(() => subtotal.value + ppnAmount.value - pphAmount.value);

const terbilang = (value: number) => {
    const n = Math.floor(Math.abs(value));
    const satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    const toWords = (x: number): string => {
        if (x < 12) return satuan[x];
        if (x < 20) return `${toWords(x - 10)} belas`;
        if (x < 100) return `${toWords(Math.floor(x / 10))} puluh${x % 10 ? ' ' + toWords(x % 10) : ''}`;
        if (x < 200) return `seratus${x - 100 ? ' ' + toWords(x - 100) : ''}`;
        if (x < 1000) return `${toWords(Math.floor(x / 100))} ratus${x % 100 ? ' ' + toWords(x % 100) : ''}`;
        if (x < 2000) return `seribu${x - 1000 ? ' ' + toWords(x - 1000) : ''}`;
        if (x < 1_000_000) return `${toWords(Math.floor(x / 1000))} ribu${x % 1000 ? ' ' + toWords(x % 1000) : ''}`;
        if (x < 1_000_000_000) return `${toWords(Math.floor(x / 1_000_000))} juta${x % 1_000_000 ? ' ' + toWords(x % 1_000_000) : ''}`;
        return `${toWords(Math.floor(x / 1_000_000_000))} miliar${x % 1_000_000_000 ? ' ' + toWords(x % 1_000_000_000) : ''}`;
    };
    const words = toWords(n).trim() || 'nol';
    return words.toUpperCase();
};

onMounted(() => {
    // Give browser a tick to render before printing
    setTimeout(() => window.print(), 50);
});
</script>

<template>
    <Head :title="`Print Invoice ${invoice.invoice_number}`" />

    <div class="p-6">
        <div class="mx-auto bg-white">
            <div class="border border-slate-300">
                <div class="grid grid-cols-2">
                    <div class="p-4 border-b border-r border-slate-300">
                        <div class="flex items-start gap-4">
                            <div class="w-24 shrink-0">
                                <img src="/assets/images/logo/logo.png" alt="Logo" class="w-full" />
                            </div>
                            <div class="text-xs text-slate-800 leading-relaxed">
                                <div class="font-bold text-sm">PT ARKADAYA HAKATO PERSADA</div>
                                <div>Jl. Raya Mabes Hankam no 41 RT.07 RW. 002</div>
                                <div>Jati Rahayu , Kec Cipayung , Jakarta Timur</div>
                                <div>No NPWP : 73.090.352.3-009.000</div>
                            </div>
                        </div>
                    </div>
                    <div class="p-4 border-b border-slate-300">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="text-xl font-extrabold tracking-wide">INVOICE</div>
                                <div class="text-xs mt-1">No. {{ invoice.invoice_number }}</div>
                            </div>
                            <div class="text-xs text-right">
                                <div class="font-semibold">{{ formatInvoiceDateLong(invoice.date) }}</div>
                                <div class="mt-3 font-semibold">DITUJUKAN KEPADA / CHARGED TO :</div>
                                <div class="font-bold">{{ invoice.customer.name }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-slate-300">
                            <th class="p-2 border-r border-slate-300 w-12 text-center">NO</th>
                            <th class="p-2 border-r border-slate-300 text-left">
                                KETERANGAN<br><span class="italic font-normal">DESCRIPTION</span>
                            </th>
                            <th class="p-2 border-r border-slate-300 w-28 text-center">
                                TIPE UNIT<br><span class="italic font-normal">UNIT TYPE</span>
                            </th>
                            <th class="p-2 border-r border-slate-300 w-28 text-center">
                                PLAT NOMOR<br><span class="italic font-normal">NO PLATE</span>
                            </th>
                            <th class="p-2 border-r border-slate-300 w-24 text-center">
                                TANGGAL<br><span class="italic font-normal">DATE</span>
                            </th>
                            <th class="p-2 w-32 text-center">
                                HARGA<br><span class="italic font-normal">PRICE</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(order, index) in invoice.orders" :key="order.id" class="border-b border-slate-200">
                            <td class="p-2 border-r border-slate-300 text-center align-top">{{ index + 1 }}</td>
                            <td class="p-2 border-r border-slate-300 align-top">
                                <div class="font-semibold">{{ order.load || 'PENGIRIMAN' }} ({{ order.industry_sector?.name || 'TEXTILLE' }})</div>
                                <div class="mt-1">
                                    <div>ORIGIN&nbsp;&nbsp;: {{ order.origin || '-' }}</div>
                                    <div>DEST&nbsp;&nbsp;&nbsp;&nbsp;: {{ order.destination || '-' }}</div>
                                    <div>DN&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ order.order_number }}</div>
                                </div>
                            </td>
                            <td class="p-2 border-r border-slate-300 text-center align-top">{{ getUnitType(order) }}</td>
                            <td class="p-2 border-r border-slate-300 text-center align-top">{{ getPlateNumber(order) }}</td>
                            <td class="p-2 border-r border-slate-300 text-center align-top">{{ formatRowDate(invoice.date) }}</td>
                            <td class="p-2 text-right align-top">
                                <div class="flex justify-between">
                                    <span class="pr-2">IDR</span>
                                    <span class="font-semibold">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(order.sales_amount || 0) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="grid grid-cols-2">
                    <div class="p-3 border-t border-r border-slate-300 text-[10px]">
                        <div class="font-semibold">TERBILANG</div>
                        <div class="italic">SAY</div>
                        <div class="mt-2 font-bold text-center"># {{ terbilang(totalPayment) }} RUPIAH #</div>
                    </div>
                    <div class="p-3 border-t border-slate-300 text-[11px]">
                        <div class="flex justify-between">
                            <span>JUMLAH</span>
                            <span>IDR</span>
                            <span class="w-28 text-right font-semibold">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(subtotal) }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span>PPN 1,1%</span>
                            <span>IDR</span>
                            <span class="w-28 text-right font-semibold">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(ppnAmount) }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span>PPH 2%</span>
                            <span>IDR</span>
                            <span class="w-28 text-right font-semibold">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(pphAmount) }}</span>
                        </div>
                        <div class="flex justify-between mt-2 pt-2 border-t border-slate-300 font-bold">
                            <span>TOTAL PAYMENT</span>
                            <span>IDR</span>
                            <span class="w-28 text-right">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(totalPayment) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style>
@page {
    size: A4 landscape;
    margin: 10mm;
}

@media print {
    html, body {
        background: white;
    }
}
</style>


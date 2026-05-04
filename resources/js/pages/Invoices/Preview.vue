<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { 
    ArrowLeft,
    Save,
    Receipt,
    Building2,
    Calendar,
    DollarSign,
    Package,
    FileText,
    CheckCircle
} from 'lucide-vue-next';

interface OrderCostDetail {
    name: string;
    amount: number;
    description: string;
}

interface OrderCost {
    id: number;
    moda: string;
    type_unit: string;
    type: string;
    vendor_id?: number;
    fleet_id?: number;
    driver_id?: number;
    vendor_plate_number?: string;
    vendor_driver_name?: string;
    fleet?: {
        plate_number: string;
    };
    description: string;
    order_cost_details: OrderCostDetail[];
}

interface Order {
    id: number;
    order_number: string;
    sales_amount: number;
    etd: string;
    eta: string;
    origin: string;
    destination: string;
    load: string;
    customer: {
        name: string;
    };
    consignee?: {
        company: string;
    };
    industry_sector: {
        name: string;
    };
    order_costs: OrderCost[];
}

interface Customer {
    id: number;
    name: string;
    due_date: number;
}

interface Totals {
    total_cost: number;
    total_sales: number;
}

interface InvoiceData {
    customer_id: number;
    order_ids: number[];
    invoice_number: string;
    date: string;
    type: string;
    due_date: number;
    description: string;
    total_amount: number;
}

interface Props {
    customer: Customer;
    orders: Order[];
    totals: Totals;
    invoiceData: InvoiceData;
}

const props = defineProps<Props>();

const form = useForm({
    customer_id: props.invoiceData.customer_id,
    order_ids: props.invoiceData.order_ids,
    invoice_number: props.invoiceData.invoice_number,
    date: props.invoiceData.date,
    type: props.invoiceData.type,
    due_date: props.invoiceData.due_date,
    description: props.invoiceData.description,
    total_amount: props.invoiceData.total_amount,
});

const goBackToStep3 = () => {
    router.get(route('invoices.create-step3'), {
        customer_id: props.customer.id,
        order_ids: props.orders.map(order => order.id)
    });
};

const saveInvoice = () => {
    form.post(route('invoices.store'), {
        onSuccess: () => {
            // Redirect handled by controller
        },
    });
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

const formatInvoiceDateLong = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
};

const formatRowDate = (date: string) => {
    // e.g. 8-Apr-26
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
    // fleet plate number isn't loaded in preview; fallback to empty unless provided later.
    return (fleetCost as any)?.fleet?.plate_number || '';
};

const ppnRate = 0.011; // 1.1%
const pphRate = 0.02;  // 2%

const subtotal = computed(() => props.orders.reduce((t, o) => t + (o.sales_amount || 0), 0));
const ppnAmount = computed(() => Math.round(subtotal.value * ppnRate));
const pphAmount = computed(() => Math.round(subtotal.value * pphRate));
const totalPayment = computed(() => subtotal.value + ppnAmount.value - pphAmount.value);

const terbilang = (value: number) => {
    // Simple Indonesian number-to-words for integers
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

const getTypeLabel = (type: string) => {
    const labels = {
        cash: 'Cash',
        term_of_payment: 'Term of Payment',
    };
    return labels[type as keyof typeof labels] || type;
};

// Calculate order cost total
const getOrderCostTotal = (order: Order) => {
    return order.order_costs.reduce((total, cost) => {
        return total + cost.order_cost_details.reduce((costTotal, detail) => {
            return costTotal + detail.amount;
        }, 0);
    }, 0);
};

// Calculate markup
const markupAmount = computed(() => {
    return form.total_amount - props.totals.total_cost;
});

const markupPercentage = computed(() => {
    if (props.totals.total_cost === 0) return 0;
    return ((form.total_amount - props.totals.total_cost) / props.totals.total_cost) * 100;
});
</script>

<template>
    <Head title="Preview Invoice" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
        <!-- Header -->
        <div class="bg-white/80 backdrop-blur-sm border-b border-slate-200/60 shadow-sm">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-slate-800 to-slate-600 bg-clip-text text-transparent">
                            Preview Invoice
                        </h1>
                        <p class="text-slate-600 mt-2">Review invoice details before saving</p>
                    </div>
                    <Button @click="goBackToStep3" variant="outline" class="h-12 px-6 rounded-xl">
                        <ArrowLeft class="h-5 w-5 mr-2" />
                        Back to Invoice Details
                    </Button>
                </div>

                <!-- Progress Steps -->
                <div class="mt-8">
                    <div class="flex items-center justify-center space-x-8">
                        <!-- Step 1 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-600">Select Customer</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 2 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-600">Select Orders</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 3 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <CheckCircle class="h-5 w-5 text-white" />
                            </div>
                            <span class="text-sm font-semibold text-green-600">Invoice Details</span>
                        </div>

                        <!-- Arrow -->
                        <div class="w-8 h-0.5 bg-green-500"></div>

                        <!-- Step 4 -->
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">4</span>
                            </div>
                            <span class="text-sm font-semibold text-blue-600">Preview</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="rounded-xl border border-slate-300 bg-white shadow-lg overflow-hidden mb-8">
                <div class="p-8">
                    <!-- Header (match provided image) -->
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
                                        <div class="text-xs mt-1">No. {{ invoiceData.invoice_number }}</div>
                                    </div>
                                    <div class="text-xs text-right">
                                        <div class="font-semibold">{{ formatInvoiceDateLong(invoiceData.date) }}</div>
                                        <div class="mt-3 font-semibold">DITUJUKAN KEPADA / CHARGED TO :</div>
                                        <div class="font-bold">{{ customer.name }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Table -->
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
                                <tr v-for="(order, index) in orders" :key="order.id" class="border-b border-slate-200">
                                    <td class="p-2 border-r border-slate-300 text-center align-top">{{ index + 1 }}</td>
                                    <td class="p-2 border-r border-slate-300 align-top">
                                        <div class="font-semibold">
                                            {{ order.load }} ({{ order.industry_sector?.name || 'TEXTILLE' }})
                                        </div>
                                        <div class="mt-1">
                                            <div>ORIGIN&nbsp;&nbsp;: {{ order.origin }}</div>
                                            <div>DEST&nbsp;&nbsp;&nbsp;&nbsp;: {{ order.destination }}</div>
                                            <div>DN&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ order.order_number }}</div>
                                        </div>
                                    </td>
                                    <td class="p-2 border-r border-slate-300 text-center align-top">{{ getUnitType(order) }}</td>
                                    <td class="p-2 border-r border-slate-300 text-center align-top">{{ getPlateNumber(order) }}</td>
                                    <td class="p-2 border-r border-slate-300 text-center align-top">{{ formatRowDate(order.etd) }}</td>
                                    <td class="p-2 text-right align-top">
                                        <div class="flex justify-between">
                                            <span class="pr-2">IDR</span>
                                            <span class="font-semibold">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(order.sales_amount || 0) }}</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Totals -->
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

            <!-- Action Buttons -->
            <div class="flex justify-between">
                <Button @click="goBackToStep3" variant="outline" class="h-12 px-6 rounded-xl">
                    <ArrowLeft class="h-5 w-5 mr-2" />
                    Back to Invoice Details
                </Button>
                
                <Button 
                    @click="saveInvoice"
                    :disabled="form.processing"
                    class="h-12 px-6 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <Save class="h-5 w-5 mr-2" />
                    {{ form.processing ? 'Saving...' : 'Save Invoice' }}
                </Button>
            </div>
        </div>
    </div>
</template>

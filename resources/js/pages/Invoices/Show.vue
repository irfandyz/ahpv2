<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Calendar, CheckCircle, Download, Edit, Plus, Printer, Receipt, Trash2 } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Order {
    id: number;
    order_number: string;
    sales_amount: number;
    origin?: string;
    destination?: string;
    pivot?: {
        amount: number;
        description?: string;
        unit?: string;
    };
    order_costs?: Array<{
        type: string;
        type_unit?: string;
        vendor_plate_number?: string;
        fleet?: {
            plate_number: string;
        };
    }>;
}

interface Customer {
    id: number;
    name: string;
}

interface InvoiceDebit {
    id: number;
    date: string;
    amount: number;
    description?: string;
    file?: string;
}

interface Invoice {
    id: number;
    invoice_number: string;
    date: string;
    due_date: number;
    total_amount: number;
    type: 'cash' | 'term_of_payment';
    status: 'pending' | 'partially_paid' | 'paid';
    description?: string;
    customer: Customer;
    orders: Order[];
    invoice_debits: InvoiceDebit[];
}

interface Props {
    invoice: Invoice;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Invoices', href: '/invoices' },
    { title: props.invoice.invoice_number, href: `/invoices/${props.invoice.id}` },
];

const showPaymentDialog = ref(false);
const showEditPaymentDialog = ref(false);
const editPaymentId = ref<number | null>(null);

const paymentForm = useForm({
    date: new Date().toISOString().split('T')[0],
    amount: 0,
    description: '',
    file: null as File | null,
});

const editPaymentForm = useForm({
    date: '',
    amount: 0,
    description: '',
    file: null as File | null,
});

const totalPaid = computed(() => props.invoice.invoice_debits.reduce((acc, item) => acc + (item.amount || 0), 0));
const remainingAmount = computed(() => Math.max(0, props.invoice.total_amount - totalPaid.value));

const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);

const formatDate = (date: string) =>
    new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });

const typeLabel = (type: string) => (type === 'cash' ? 'Cash' : 'Term of Payment');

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

const ppnRate = 0.011;
const pphRate = 0.02;

const subtotal = computed(() => props.invoice.orders.reduce((t, o) => t + (o.pivot?.amount || o.sales_amount || 0), 0));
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

const handlePrint = () => {
    window.open(route('invoices.print', props.invoice.id), '_blank');
};

const setFullPayment = () => {
    paymentForm.amount = remainingAmount.value;
};

const openAddPayment = () => {
    paymentForm.reset();
    paymentForm.clearErrors();
    paymentForm.date = new Date().toISOString().split('T')[0];
    paymentForm.amount = remainingAmount.value;
    showPaymentDialog.value = true;
};

const submitPayment = () => {
    paymentForm.post(route('invoices.store-payment', props.invoice.id), {
        preserveScroll: true,
        onSuccess: () => {
            showPaymentDialog.value = false;
        },
    });
};

const openEditPayment = (payment: InvoiceDebit) => {
    editPaymentId.value = payment.id;
    editPaymentForm.clearErrors();
    editPaymentForm.date = payment.date?.slice(0, 10) || new Date().toISOString().slice(0, 10);
    editPaymentForm.amount = payment.amount;
    editPaymentForm.description = payment.description || '';
    editPaymentForm.file = null;
    showEditPaymentDialog.value = true;
};

const submitEditPayment = () => {
    if (!editPaymentId.value) return;
    editPaymentForm.post(route('invoices.update-payment', { invoice: props.invoice.id, invoice_debit: editPaymentId.value }), {
        preserveScroll: true,
        onSuccess: () => {
            showEditPaymentDialog.value = false;
            editPaymentId.value = null;
        },
    });
};

const deletePayment = (id: number) => {
    if (!confirm('Hapus data pembayaran ini?')) return;
    router.delete(route('invoices.delete-payment', { invoice: props.invoice.id, invoice_debit: id }), {
        preserveScroll: true,
    });
};

const downloadFile = (filePath?: string) => {
    if (!filePath) return;
    window.open(`/storage/${filePath}`, '_blank');
};

const statusLabel = (status: Invoice['status']) => {
    const map: Record<Invoice['status'], string> = {
        pending: 'Pending',
        partially_paid: 'Partially Paid',
        paid: 'Paid',
    };
    return map[status] ?? status;
};

const statusBadgeClass = (status: Invoice['status']) => {
    const map: Record<Invoice['status'], string> = {
        pending: 'bg-yellow-50 text-yellow-800 border-yellow-200',
        partially_paid: 'bg-blue-50 text-blue-800 border-blue-200',
        paid: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    };
    return map[status] ?? 'bg-slate-50 text-slate-700 border-slate-200';
};
</script>

<template>
    <Head :title="`Invoice ${invoice.invoice_number}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900 print:hidden">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="flex items-center gap-5 text-white min-w-0">
                        <div class="h-14 w-14 rounded-2xl bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg shrink-0">
                            <Receipt class="h-7 w-7 text-white" />
                        </div>
                        <div class="min-w-0">
                            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight truncate">{{ invoice.invoice_number }}</h1>
                            <p class="mt-1 text-sm text-blue-200">Invoice detail & payment tracking</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Link :href="route('invoices.index')">
                            <Button variant="outline" class="bg-white/10 border-white/20 text-white hover:bg-white/20 hover:text-white">
                                Back to Invoices
                            </Button>
                        </Link>
                        <Button @click="handlePrint" class="bg-white/10 border border-white/20 text-white hover:bg-white/20">
                            <Printer class="h-4 w-4 mr-2" />
                            Print
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <!-- Summary cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 print:hidden">
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg">
                    <CardContent class="p-5">
                        <p class="text-xs text-slate-500">Invoice Amount</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ formatCurrency(invoice.total_amount) }}</p>
                    </CardContent>
                </Card>
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg">
                    <CardContent class="p-5">
                        <p class="text-xs text-slate-500">Total Paid</p>
                        <p class="mt-1 text-xl font-bold text-emerald-700">{{ formatCurrency(totalPaid) }}</p>
                    </CardContent>
                </Card>
                <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg">
                    <CardContent class="p-5">
                        <p class="text-xs text-slate-500">Remaining</p>
                        <p class="mt-1 text-xl font-bold text-red-700">{{ formatCurrency(remainingAmount) }}</p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2">
                    <div class="mx-auto bg-white border border-slate-300 shadow-lg print:shadow-none print:border-slate-400">
                        <div class="p-8">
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
                                                <div class="font-semibold">{{ order.pivot?.description || `Order ${order.order_number}` }}</div>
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
                                                    <span class="font-semibold">{{ new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(order.pivot?.amount ?? order.sales_amount) }}</span>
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
                </div>

                <div class="space-y-6 print:hidden">
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
                            <CardTitle class="text-lg font-semibold text-slate-800">Payment Summary</CardTitle>
                            <CardDescription class="text-slate-600">Full / partial payment tracking</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Invoice Amount</span>
                                <span class="font-semibold">{{ formatCurrency(invoice.total_amount) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Total Paid</span>
                                <span class="font-semibold text-emerald-700">{{ formatCurrency(totalPaid) }}</span>
                            </div>
                            <div class="flex justify-between border-t pt-3">
                                <span class="text-slate-500">Remaining</span>
                                <span class="font-semibold text-red-700">{{ formatCurrency(remainingAmount) }}</span>
                            </div>
                            <Button @click="openAddPayment" class="w-full" :disabled="remainingAmount <= 0">
                                <Plus class="h-4 w-4 mr-2" />
                                Add Payment
                            </Button>
                        </CardContent>
                    </Card>

                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                            <CardTitle class="text-lg font-semibold text-slate-800">Payment History</CardTitle>
                            <CardDescription class="text-slate-600">{{ invoice.invoice_debits.length }} payment records</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6">
                            <div v-if="invoice.invoice_debits.length === 0" class="text-sm text-slate-500 text-center py-4">
                                No payment recorded yet.
                            </div>
                            <div v-else class="space-y-3">
                                <div
                                    v-for="item in invoice.invoice_debits"
                                    :key="item.id"
                                    class="rounded-lg border border-slate-200 p-3 bg-slate-50"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">{{ formatCurrency(item.amount) }}</p>
                                            <p class="text-xs text-slate-500 flex items-center gap-1 mt-1">
                                                <Calendar class="h-3 w-3" />
                                                {{ formatDate(item.date) }}
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <Button size="sm" variant="outline" @click="openEditPayment(item)">
                                                <Edit class="h-3.5 w-3.5" />
                                            </Button>
                                            <Button size="sm" variant="destructive" @click="deletePayment(item.id)">
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </Button>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-2">{{ item.description || '-' }}</p>
                                    <Button
                                        v-if="item.file"
                                        size="sm"
                                        variant="outline"
                                        class="mt-2 w-full"
                                        @click="downloadFile(item.file)"
                                    >
                                        <Download class="h-3.5 w-3.5 mr-1" />
                                        Download proof
                                    </Button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>

        <Dialog :open="showPaymentDialog" @update:open="showPaymentDialog = $event">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Add Payment</DialogTitle>
                    <DialogDescription>Catat pembayaran customer (full atau partial).</DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-2">
                    <div>
                        <Label for="payment-date">Payment Date</Label>
                        <Input id="payment-date" v-model="paymentForm.date" type="date" class="mt-1" />
                        <p v-if="paymentForm.errors.date" class="text-sm text-red-600 mt-1">{{ paymentForm.errors.date }}</p>
                    </div>
                    <div>
                        <div class="flex items-center justify-between">
                            <Label for="payment-amount">Amount</Label>
                            <Button type="button" size="sm" variant="outline" @click="setFullPayment">Pay Full</Button>
                        </div>
                        <Input id="payment-amount" v-model="paymentForm.amount" type="number" min="1" class="mt-1" />
                        <p class="text-xs text-slate-500 mt-1">Remaining: {{ formatCurrency(remainingAmount) }}</p>
                        <p v-if="paymentForm.errors.amount" class="text-sm text-red-600 mt-1">{{ paymentForm.errors.amount }}</p>
                    </div>
                    <div>
                        <Label for="payment-description">Description</Label>
                        <Textarea id="payment-description" v-model="paymentForm.description" class="mt-1" />
                        <p v-if="paymentForm.errors.description" class="text-sm text-red-600 mt-1">{{ paymentForm.errors.description }}</p>
                    </div>
                    <div>
                        <Label for="payment-file">Attachment (optional)</Label>
                        <Input
                            id="payment-file"
                            type="file"
                            class="mt-1"
                            @change="paymentForm.file = ($event.target as HTMLInputElement).files?.[0] || null"
                        />
                        <p v-if="paymentForm.errors.file" class="text-sm text-red-600 mt-1">{{ paymentForm.errors.file }}</p>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="showPaymentDialog = false">Cancel</Button>
                    <Button @click="submitPayment" :disabled="paymentForm.processing">
                        <CheckCircle class="h-4 w-4 mr-1" />
                        Save Payment
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog :open="showEditPaymentDialog" @update:open="showEditPaymentDialog = $event">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit Payment</DialogTitle>
                    <DialogDescription>Perbarui data pembayaran customer.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-2">
                    <div>
                        <Label for="edit-payment-date">Payment Date</Label>
                        <Input id="edit-payment-date" v-model="editPaymentForm.date" type="date" class="mt-1" />
                        <p v-if="editPaymentForm.errors.date" class="text-sm text-red-600 mt-1">{{ editPaymentForm.errors.date }}</p>
                    </div>
                    <div>
                        <Label for="edit-payment-amount">Amount</Label>
                        <Input id="edit-payment-amount" v-model="editPaymentForm.amount" type="number" min="1" class="mt-1" />
                        <p v-if="editPaymentForm.errors.amount" class="text-sm text-red-600 mt-1">{{ editPaymentForm.errors.amount }}</p>
                    </div>
                    <div>
                        <Label for="edit-payment-description">Description</Label>
                        <Textarea id="edit-payment-description" v-model="editPaymentForm.description" class="mt-1" />
                        <p v-if="editPaymentForm.errors.description" class="text-sm text-red-600 mt-1">{{ editPaymentForm.errors.description }}</p>
                    </div>
                    <div>
                        <Label for="edit-payment-file">Replace Attachment (optional)</Label>
                        <Input
                            id="edit-payment-file"
                            type="file"
                            class="mt-1"
                            @change="editPaymentForm.file = ($event.target as HTMLInputElement).files?.[0] || null"
                        />
                        <p v-if="editPaymentForm.errors.file" class="text-sm text-red-600 mt-1">{{ editPaymentForm.errors.file }}</p>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="showEditPaymentDialog = false">Cancel</Button>
                    <Button @click="submitEditPayment" :disabled="editPaymentForm.processing">Update Payment</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { 
    ArrowLeft,
    DollarSign,
    Calendar,
    User,
    FileText,
    AlertCircle,
    CheckCircle,
    Clock,
    Receipt,
    Upload,
    Download,
    Building2,
    Package,
    Edit,
    Trash2,
} from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { useRole } from '@/composables/useRole';

interface OrderCostDetail {
    id: number;
    name: string;
    amount: number;
    description?: string;
}

interface OrderCost {
    id: number;
    total_cost: number;
    moda: string;
    type_unit: string;
    description: string;
    vendor: {
        company: string;
    };
    order: {
        order_number: string;
        customer: {
            name: string;
        };
    };
    order_cost_details: OrderCostDetail[];
}

interface VendorOrderCreditCostOrder {
    id: number;
    total_cost: number;
    order_cost: OrderCost;
}

interface VendorOrderCreditDetail {
    id: number;
    description: string;
    date: string;
    amount: number;
    file: string;
    approved_by?: {
        name: string;
    };
    approval_file?: string;
    approval_note?: string;
    approved_at?: string;
}

interface VendorOrderCredit {
    id: number;
    invoice_number: string;
    total_cost: number;
    status: string;
    created_at: string;
    approval_note?: string;
    created_by: {
        name: string;
    };
    vendor_order_credit_cost_orders: VendorOrderCreditCostOrder[];
    vendor_order_credit_details: VendorOrderCreditDetail[];
}

interface Props {
    vendorOrderCredit: VendorOrderCredit;
}

const props = defineProps<Props>();
const { canAccessVendorOrderCreditsFinance } = useRole();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Vendor Order Credits', href: '/vendor-order-credits' },
    { title: props.vendorOrderCredit.invoice_number, href: '#' },
];

const moneyInt = (value: unknown): number => {
    if (value === null || value === undefined || value === '') return 0;
    if (typeof value === 'number') return Number.isFinite(value) ? Math.round(value) : 0;
    const n = Number(String(value).replace(/\s/g, ''));
    return Number.isFinite(n) ? Math.round(n) : 0;
};

const creditTotalCost = computed(() => moneyInt(props.vendorOrderCredit.total_cost));

// Dialog untuk Payment Proposal
const showPaymentDialog = ref(false);
const paymentForm = useForm({
    description: '',
    date: new Date().toISOString().split('T')[0],
    amount: 0,
    file: null as File | null,
});

// Dialog untuk Approval
const showApprovalDialog = ref(false);
const approvalDetailId = ref<number | null>(null);
const approvalForm = useForm({
    approval_file: null as File | null,
    approval_note: '',
});

// Dialog untuk Edit Payment Proposal
const showEditPaymentDialog = ref(false);
const editPaymentDetailId = ref<number | null>(null);
const editPaymentForm = useForm({
    description: '',
    date: '',
    amount: 0,
    file: null as File | null,
});

const openPaymentDialog = () => {
    // Jumlah maksimal = total cost - total dibayar - sedang diajukan
    const maxAmount = creditTotalCost.value - totalPaid.value - totalPending.value;
    paymentForm.amount = Math.max(0, maxAmount);
    showPaymentDialog.value = true;
};

const closePaymentDialog = () => {
    showPaymentDialog.value = false;
    paymentForm.reset();
    paymentForm.clearErrors();
};

const submitPaymentProposal = () => {
    // Jumlah maksimal = total cost - total dibayar - sedang diajukan
    const maxAmount = creditTotalCost.value - totalPaid.value - totalPending.value;
    
    if (paymentForm.amount > maxAmount) {
        paymentForm.setError('amount', `Jumlah tidak boleh melebihi sisa tagihan (${formatCurrency(maxAmount)})`);
        return;
    }
    
    if (paymentForm.amount <= 0) {
        paymentForm.setError('amount', `Jumlah harus lebih dari 0`);
        return;
    }

    paymentForm.post(route('vendor-order-credits.store-payment-proposal', props.vendorOrderCredit.id), {
        preserveScroll: true,
        onSuccess: () => {
            closePaymentDialog();
        },
    });
};

const openApprovalDialog = (detailId: number) => {
    approvalDetailId.value = detailId;
    showApprovalDialog.value = true;
};

const closeApprovalDialog = () => {
    showApprovalDialog.value = false;
    approvalForm.reset();
    approvalForm.clearErrors();
    approvalDetailId.value = null;
};

const submitApproval = () => {
    if (!approvalDetailId.value) return;

    approvalForm.post(route('vendor-order-credits.approve-payment', {
        vendor_order_credit: props.vendorOrderCredit.id,
        vendor_order_credit_detail: approvalDetailId.value
    }), {
        preserveScroll: true,
        onSuccess: () => {
            closeApprovalDialog();
        },
    });
};

const openEditPaymentDialog = (detail: VendorOrderCreditDetail) => {
    editPaymentDetailId.value = detail.id;
    editPaymentForm.description = detail.description || '';
    // Convert date to YYYY-MM-DD format for input[type="date"]
    const date = new Date(detail.date);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    editPaymentForm.date = `${year}-${month}-${day}`;
    editPaymentForm.amount = moneyInt(detail.amount);
    editPaymentForm.file = null; // Reset file
    editPaymentForm.clearErrors();
    showEditPaymentDialog.value = true;
};

const closeEditPaymentDialog = () => {
    showEditPaymentDialog.value = false;
    editPaymentForm.reset();
    editPaymentForm.clearErrors();
    editPaymentDetailId.value = null;
};

const submitEditPayment = () => {
    if (!editPaymentDetailId.value) return;

    // Jumlah maksimal = total cost - total dibayar - (sedang diajukan - current proposal)
    // Karena kita mengedit proposal yang sedang diajukan, maka totalPending sudah include current proposal
    const currentProposal = props.vendorOrderCredit.vendor_order_credit_details.find(d => d.id === editPaymentDetailId.value);
    const pendingWithoutCurrent = totalPending.value - moneyInt(currentProposal?.amount);
    const maxAmount = creditTotalCost.value - totalPaid.value - pendingWithoutCurrent;
    
    if (editPaymentForm.amount > maxAmount) {
        editPaymentForm.setError('amount', `Jumlah tidak boleh melebihi sisa tagihan (${formatCurrency(maxAmount)})`);
        return;
    }
    
    if (editPaymentForm.amount <= 0) {
        editPaymentForm.setError('amount', `Jumlah harus lebih dari 0`);
        return;
    }

    editPaymentForm.post(route('vendor-order-credits.update-payment-proposal', {
        vendor_order_credit: props.vendorOrderCredit.id,
        vendor_order_credit_detail: editPaymentDetailId.value
    }), {
        preserveScroll: true,
        onSuccess: () => {
            closeEditPaymentDialog();
        },
    });
};

const deletePayment = (detailId: number) => {
    if (!confirm('Apakah Anda yakin ingin menghapus proposal pembayaran ini?')) {
        return;
    }

    router.delete(route('vendor-order-credits.delete-payment-proposal', {
        vendor_order_credit: props.vendorOrderCredit.id,
        vendor_order_credit_detail: detailId
    }), {
        preserveScroll: true,
    });
};

const downloadFile = (filePath: string, detailId: number) => {
    if (!filePath) return;
    
    const url = `/storage/${filePath}`;
    window.open(url, '_blank');
};

const totalPaid = computed(() => {
    if (!props.vendorOrderCredit.vendor_order_credit_details) return 0;
    return props.vendorOrderCredit.vendor_order_credit_details
        .filter(detail => detail.approved_at)
        .reduce((sum, detail) => sum + moneyInt(detail.amount), 0);
});

const totalPending = computed(() => {
    if (!props.vendorOrderCredit.vendor_order_credit_details) return 0;
    return props.vendorOrderCredit.vendor_order_credit_details
        .filter(detail => !detail.approved_at)
        .reduce((sum, detail) => sum + moneyInt(detail.amount), 0);
});

const remainingAmount = computed(() => {
    return creditTotalCost.value - totalPaid.value;
});

const getStatusColor = (status: string) => {
    const colors = {
        unpaid: 'bg-red-50 text-red-800 border-red-200',
        pending_approval: 'bg-yellow-50 text-yellow-800 border-yellow-200',
        partially_paid: 'bg-blue-50 text-blue-800 border-blue-200',
        paid: 'bg-green-100 text-green-800 border-green-300',
    };
    return colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800 border-gray-200';
};

const getStatusLabel = (status: string) => {
    const labels = {
        unpaid: 'Unpaid',
        pending_approval: 'Pending Approval',
        partially_paid: 'Partially Paid',
        paid: 'Paid',
    };
    return labels[status as keyof typeof labels] || status;
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

</script>

<template>
    <Head :title="vendorOrderCredit.invoice_number" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <button
                            @click="router.visit(route('vendor-order-credits.index'))"
                            class="flex-shrink-0 p-2 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 hover:bg-white/20 transition-all duration-300"
                        >
                            <ArrowLeft class="h-6 w-6 text-white" />
                        </button>
                        <div class="flex-shrink-0">
                            <div class="relative">
                                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                                    <Receipt class="h-8 w-8 text-white" />
                                </div>
                            </div>
                        </div>
                        <div class="text-white">
                            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ vendorOrderCredit.invoice_number }}</h1>
                            <p class="mt-2 text-sm text-blue-200">Vendor Order Credit Details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6 space-y-8">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left Column -->
                <div class="space-y-6">
                    <!-- Info Card -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <DollarSign class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Vendor Order Credit Information</span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-8 space-y-6">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                                <div class="text-center p-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-200/50">
                                    <DollarSign class="h-5 w-5 text-blue-600 mx-auto mb-2" />
                                    <p class="text-xs text-blue-600 mb-1">Total Cost</p>
                                    <p class="text-lg font-bold text-blue-900">
                                        {{ formatCurrency(creditTotalCost) }}
                                    </p>
                                </div>
                                
                                <div class="text-center p-4 bg-gradient-to-br from-yellow-50 to-amber-50 rounded-xl border border-yellow-200/50">
                                    <Clock class="h-5 w-5 text-yellow-600 mx-auto mb-2" />
                                    <p class="text-xs text-yellow-600 mb-1">Pending Proposal</p>
                                    <p class="text-lg font-bold text-yellow-900">
                                        {{ formatCurrency(totalPending) }}
                                    </p>
                                </div>
                                
                                <div class="text-center p-4 bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-200/50">
                                    <CheckCircle class="h-5 w-5 text-green-600 mx-auto mb-2" />
                                    <p class="text-xs text-green-600 mb-1">Total Paid</p>
                                    <p class="text-lg font-bold text-green-900">
                                        {{ formatCurrency(totalPaid) }}
                                    </p>
                                </div>
                                
                                <div class="text-center p-4 bg-gradient-to-br from-red-50 to-rose-50 rounded-xl border border-red-200/50">
                                    <AlertCircle class="h-5 w-5 text-red-600 mx-auto mb-2" />
                                    <p class="text-xs text-red-600 mb-1">Outstanding Amount</p>
                                    <p class="text-lg font-bold text-red-900">
                                        {{ formatCurrency(remainingAmount) }}
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Status Badge -->
                            <div class="flex items-center justify-center pt-4 border-t border-gray-200">
                                <div class="flex items-center space-x-3">
                                    <Label class="text-sm font-semibold text-gray-600">Status:</Label>
                                    <Badge :class="getStatusColor(vendorOrderCredit.status)" class="text-sm py-1.5 px-4">
                                        {{ getStatusLabel(vendorOrderCredit.status) }}
                                    </Badge>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Order Costs -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-indigo-50 to-purple-50 border-b border-indigo-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-indigo-100 rounded-lg">
                                    <Package class="h-5 w-5 text-indigo-600" />
                                </div>
                                <span>Order Costs</span>
                            </CardTitle>
                            <CardDescription>{{ vendorOrderCredit.vendor_order_credit_cost_orders.length }} order cost</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div v-for="costOrder in vendorOrderCredit.vendor_order_credit_cost_orders" 
                                :key="costOrder.id"
                                class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-start justify-between mb-3">
                                    <div>
                                        <p class="font-semibold text-gray-900">{{ costOrder.order_cost?.order?.order_number || '-' }}</p>
                                        <p class="text-sm text-gray-600">{{ costOrder.order_cost?.order?.customer?.name || '-' }}</p>
                                    </div>
                                    <Badge class="bg-blue-100 text-blue-800">
                                        {{ formatCurrency(costOrder.total_cost) }}
                                    </Badge>
                                </div>
                                <div class="grid grid-cols-2 gap-4 text-sm mb-3">
                                    <div>
                                        <p class="text-gray-600">Vendor:</p>
                                        <p class="font-medium text-gray-900">{{ costOrder.order_cost?.vendor?.company || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-600">Moda:</p>
                                        <p class="font-medium text-gray-900">{{ costOrder.order_cost?.moda || '-' }}</p>
                                    </div>
                                </div>
                                <div v-if="costOrder.order_cost?.order_cost_details && costOrder.order_cost.order_cost_details.length > 0">
                                    <p class="text-sm font-medium text-gray-700 mb-2">Detail:</p>
                                    <div class="space-y-1">
                                        <div v-for="detail in costOrder.order_cost.order_cost_details" :key="detail.id"
                                            class="flex justify-between text-sm">
                                            <span class="text-gray-600">{{ detail.name }}</span>
                                            <span class="font-medium text-gray-900">{{ formatCurrency(moneyInt(detail.amount)) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Info Card -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-slate-50 to-gray-50 border-b border-gray-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-slate-100 rounded-lg">
                                    <User class="h-5 w-5 text-slate-600" />
                                </div>
                                <span>Information</span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-6 space-y-4">
                            <div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-200/50">
                                <Label class="text-sm text-blue-600 font-medium">Created By</Label>
                                <p class="text-base font-bold text-blue-900">{{ vendorOrderCredit.created_by.name }}</p>
                            </div>
                            <div class="p-4 bg-gradient-to-br from-indigo-50 to-purple-50 rounded-xl border border-indigo-200/50">
                                <Label class="text-sm text-indigo-600 font-medium">Created At</Label>
                                <p class="text-base font-bold text-indigo-900">{{ formatDate(vendorOrderCredit.created_at) }}</p>
                            </div>
                            <div v-if="vendorOrderCredit.approval_note" class="p-4 bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-200/50">
                                <Label class="text-sm text-green-600 font-medium flex items-center gap-2">
                                    <FileText class="h-4 w-4" />
                                    Approval Note
                                </Label>
                                <p class="text-base text-green-900 mt-2 whitespace-pre-wrap">{{ vendorOrderCredit.approval_note }}</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Payment History -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-green-50 to-emerald-50 border-b border-green-100/50">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="p-2 bg-green-100 rounded-lg">
                                        <Clock class="h-5 w-5 text-green-600" />
                                    </div>
                                    <div>
                                        <CardTitle class="text-xl font-semibold text-gray-800">Payment History</CardTitle>
                                        <CardDescription>{{ vendorOrderCredit.vendor_order_credit_details.length }} payments</CardDescription>
                                    </div>
                                </div>
                                <Button 
                                    v-if="canAccessVendorOrderCreditsFinance() && vendorOrderCredit.status !== 'paid'"
                                    @click="openPaymentDialog"
                                    class="bg-blue-600 hover:bg-blue-700"
                                >
                                    <Receipt class="mr-2 h-4 w-4" />
                                    Create Payment Proposal
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div v-if="vendorOrderCredit.vendor_order_credit_details.length === 0" 
                                class="text-center py-8 text-gray-500">
                                <Clock class="mx-auto h-12 w-12 text-gray-400 mb-2" />
                                <p>No payments yet</p>
                            </div>

                            <div v-for="detail in vendorOrderCredit.vendor_order_credit_details" :key="detail.id"
                                class="border border-gray-200 rounded-xl p-6 bg-gradient-to-br from-white to-gray-50/50 hover:shadow-lg transition-all duration-300">
                                <div class="flex items-start justify-between mb-4">
                                    <div class="flex items-start space-x-4">
                                        <div :class="detail.approved_at ? 'bg-green-100' : 'bg-yellow-100'" 
                                            class="p-3 rounded-xl">
                                            <DollarSign :class="detail.approved_at ? 'text-green-600' : 'text-yellow-600'" class="h-6 w-6" />
                                        </div>
                                        <div>
                                            <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(moneyInt(detail.amount)) }}</p>
                                            <div class="flex items-center gap-2 mt-1">
                                                <Calendar class="h-4 w-4 text-gray-500" />
                                                <p class="text-sm text-gray-600">{{ formatDate(detail.date) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <Badge 
                                        :class="detail.approved_at ? 'bg-green-50 text-green-800 border-green-200' : 'bg-yellow-50 text-yellow-800 border-yellow-200'"
                                        class="border px-3 py-1.5"
                                    >
                                        {{ detail.approved_at ? 'Approved' : 'Pending' }}
                                    </Badge>
                                </div>
                                <p class="text-sm text-gray-700 mb-4 font-medium">{{ detail.description || 'No description' }}</p>
                                
                                <!-- Approval Information -->
                                <div v-if="detail.approved_at" class="mb-4 space-y-3">
                                    <div class="flex items-center gap-2 text-sm text-green-600 bg-green-50 p-3 rounded-lg border border-green-200">
                                        <CheckCircle class="h-4 w-4 flex-shrink-0" />
                                        <span class="font-medium">Approved by {{ detail.approved_by?.name }} on {{ formatDate(detail.approved_at) }}</span>
                                    </div>
                                    
                                    <!-- Approval Note -->
                                    <div v-if="detail.approval_note" class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                        <div class="flex items-start gap-2">
                                            <FileText class="h-4 w-4 text-blue-600 mt-0.5 flex-shrink-0" />
                                            <div class="flex-1">
                                                <Label class="text-xs text-blue-600 font-medium mb-1 block">Approval Note:</Label>
                                                <p class="text-sm text-blue-900 whitespace-pre-wrap">{{ detail.approval_note }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- File Download & Actions -->
                                <div class="mt-4 flex flex-col sm:flex-row gap-2">
                                    <Button 
                                        v-if="detail.file"
                                        size="sm" 
                                        variant="outline"
                                        @click="downloadFile(detail.file, detail.id)"
                                        class="flex-1 border-gray-300 hover:bg-gray-50"
                                    >
                                        <Download class="mr-2 h-4 w-4" />
                                        Download Proposal File
                                    </Button>
                                    
                                    <Button 
                                        v-if="detail.approval_file"
                                        size="sm" 
                                        variant="outline"
                                        @click="downloadFile(detail.approval_file, detail.id)"
                                        class="flex-1 border-green-300 hover:bg-green-50 text-green-700"
                                    >
                                        <Download class="mr-2 h-4 w-4" />
                                        Download Approval File
                                    </Button>
                                    
                                    <!-- Button Edit (operator/dev) -->
                                    <Button 
                                        v-if="!detail.approved_at && canAccessVendorOrderCreditsFinance()"
                                        size="sm" 
                                        @click="openEditPaymentDialog(detail)"
                                        class="bg-blue-600 hover:bg-blue-700"
                                    >
                                        <Edit class="mr-2 h-4 w-4" />
                                        Edit
                                    </Button>
                                    
                                    <!-- Button Delete (operator/dev) -->
                                    <Button 
                                        v-if="!detail.approved_at && canAccessVendorOrderCreditsFinance()"
                                        size="sm" 
                                        @click="deletePayment(detail.id)"
                                        class="bg-red-600 hover:bg-red-700"
                                        variant="destructive"
                                    >
                                        <Trash2 class="mr-2 h-4 w-4" />
                                        Delete
                                    </Button>
                                    
                                    <!-- Button Approve (finance/dev) -->
                                    <Button 
                                        v-if="!detail.approved_at && canAccessVendorOrderCreditsFinance()"
                                        size="sm" 
                                        @click="openApprovalDialog(detail.id)"
                                        class="bg-green-600 hover:bg-green-700"
                                    >
                                        <CheckCircle class="mr-2 h-4 w-4" />
                                        Approve Payment
                                    </Button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

        </div>

        <!-- Payment Dialog -->
        <Dialog :open="showPaymentDialog" @update:open="showPaymentDialog = $event">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Create Payment Proposal</DialogTitle>
                    <DialogDescription>
                        Submit a payment proposal for this vendor order credit
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-4">
                    <div>
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="paymentForm.description"
                            placeholder="Enter payment description..."
                            class="mt-1"
                        />
                        <p v-if="paymentForm.errors.description" class="text-sm text-red-600 mt-1">
                            {{ paymentForm.errors.description }}
                        </p>
                    </div>

                    <div>
                        <Label for="date">Date</Label>
                        <Input
                            id="date"
                            v-model="paymentForm.date"
                            type="date"
                            class="mt-1"
                        />
                        <p v-if="paymentForm.errors.date" class="text-sm text-red-600 mt-1">
                            {{ paymentForm.errors.date }}
                        </p>
                    </div>

                    <div>
                        <Label for="amount">Amount (Max: {{ formatCurrency(creditTotalCost - totalPaid - totalPending) }})</Label>
                        <Input
                            id="amount"
                            v-model="paymentForm.amount"
                            type="number"
                            :min="1"
                            :max="creditTotalCost - totalPaid - totalPending"
                            class="mt-1"
                        />
                        <p v-if="paymentForm.errors.amount" class="text-sm text-red-600 mt-1">
                            {{ paymentForm.errors.amount }}
                        </p>
                    </div>

                    <div>
                        <Label for="file">File (optional)</Label>
                        <Input
                            id="file"
                            type="file"
                            @change="paymentForm.file = ($event.target as HTMLInputElement).files?.[0] || null"
                            class="mt-1"
                        />
                        <p v-if="paymentForm.errors.file" class="text-sm text-red-600 mt-1">
                            {{ paymentForm.errors.file }}
                        </p>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="closePaymentDialog" :disabled="paymentForm.processing">
                        Cancel
                    </Button>
                    <Button @click="submitPaymentProposal" :disabled="paymentForm.processing">
                        Save
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Edit Payment Dialog -->
        <Dialog :open="showEditPaymentDialog" @update:open="showEditPaymentDialog = $event">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit Payment Proposal</DialogTitle>
                    <DialogDescription>
                        Edit payment proposal that hasn't been approved
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-4">
                    <div>
                        <Label for="edit-description">Description</Label>
                        <Textarea
                            id="edit-description"
                            v-model="editPaymentForm.description"
                            placeholder="Enter payment description..."
                            class="mt-1"
                        />
                        <p v-if="editPaymentForm.errors.description" class="text-sm text-red-600 mt-1">
                            {{ editPaymentForm.errors.description }}
                        </p>
                    </div>

                    <div>
                        <Label for="edit-date">Date</Label>
                        <Input
                            id="edit-date"
                            v-model="editPaymentForm.date"
                            type="date"
                            class="mt-1"
                        />
                        <p v-if="editPaymentForm.errors.date" class="text-sm text-red-600 mt-1">
                            {{ editPaymentForm.errors.date }}
                        </p>
                    </div>

                    <div>
                        <Label for="edit-amount">Amount</Label>
                        <Input
                            id="edit-amount"
                            v-model="editPaymentForm.amount"
                            type="number"
                            :min="1"
                            class="mt-1"
                        />
                        <p v-if="editPaymentForm.errors.amount" class="text-sm text-red-600 mt-1">
                            {{ editPaymentForm.errors.amount }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            Max: {{ (() => {
                                const currentProposal = vendorOrderCredit.vendor_order_credit_details.find((d: VendorOrderCreditDetail) => d.id === editPaymentDetailId);
                                const pendingWithoutCurrent = totalPending - moneyInt(currentProposal?.amount);
                                return formatCurrency(creditTotalCost - totalPaid - pendingWithoutCurrent);
                            })() }}
                        </p>
                    </div>

                    <div>
                        <Label for="edit-file">Supporting File (Optional)</Label>
                        <Input
                            id="edit-file"
                            type="file"
                            @change="(e: any) => editPaymentForm.file = e.target.files[0]"
                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                            class="mt-1"
                        />
                        <p v-if="editPaymentForm.errors.file" class="text-sm text-red-600 mt-1">
                            {{ editPaymentForm.errors.file }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            Leave empty if you don't want to change the file
                        </p>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="closeEditPaymentDialog">
                        Cancel
                    </Button>
                    <Button @click="submitEditPayment" :disabled="editPaymentForm.processing">
                        <CheckCircle v-if="!editPaymentForm.processing" class="mr-2 h-4 w-4" />
                        {{ editPaymentForm.processing ? 'Saving...' : 'Save' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Approval Dialog -->
        <Dialog :open="showApprovalDialog" @update:open="showApprovalDialog = $event">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Approve Payment</DialogTitle>
                    <DialogDescription>
                        Approve this payment
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-4">
                    <div>
                        <Label for="approval_file">Approval File (optional)</Label>
                        <Input
                            id="approval_file"
                            type="file"
                            @change="approvalForm.approval_file = ($event.target as HTMLInputElement).files?.[0] || null"
                            class="mt-1"
                        />
                        <p v-if="approvalForm.errors.approval_file" class="text-sm text-red-600 mt-1">
                            {{ approvalForm.errors.approval_file }}
                        </p>
                    </div>
                    <div>
                        <Label for="approval_note">Approval Note (optional)</Label>
                        <Textarea
                            id="approval_note"
                            v-model="approvalForm.approval_note"
                            placeholder="Tambahkan catatan untuk approval pembayaran ini..."
                            :rows="4"
                            class="mt-1"
                        />
                        <p v-if="approvalForm.errors.approval_note" class="text-sm text-red-600 mt-1">
                            {{ approvalForm.errors.approval_note }}
                        </p>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="closeApprovalDialog" :disabled="approvalForm.processing">
                        Cancel
                    </Button>
                    <Button @click="submitApproval" :disabled="approvalForm.processing" class="bg-green-600 hover:bg-green-700">
                        Approve
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { debounce } from 'lodash-es';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Badge } from '@/components/ui/badge';
import { Plus, Pencil, Trash2, Paperclip, Download, Search, ReceiptText, Calendar, FileText, DollarSign, Tag } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface Category {
    id: number;
    name: string;
    color: string;
    default_expense_type: 'cogs' | 'opex';
}

interface Attachment {
    id: number;
    file_path: string;
    original_name: string;
}

interface OverheadItem {
    id: number;
    date: string;
    amount: number;
    expense_type: 'cogs' | 'opex';
    description?: string;
    category: Category;
    attachments: Attachment[];
}

interface PaginationData {
    data: OverheadItem[];
    current_page: number;
    last_page: number;
    total: number;
}

interface Props {
    overheads: PaginationData;
    categories: Category[];
    filters: {
        search: string;
        category_id?: string;
        month?: string;
        year?: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Overhead Management', href: '/overheads/analytics' },
    { title: 'Overhead Data', href: '/overheads/data' },
];

const search = ref(props.filters.search || '');
const categoryId = ref(props.filters.category_id || '');
const month = ref(props.filters.month || '');
const year = ref(props.filters.year || '');

const showCreateDialog = ref(false);
const showEditDialog = ref(false);
const editTarget = ref<OverheadItem | null>(null);

const createForm = useForm({
    date: new Date().toISOString().split('T')[0],
    overhead_category_id: '',
    amount: 0,
    expense_type: 'opex' as 'cogs' | 'opex',
    description: '',
    attachments: [] as File[],
});

const editForm = useForm({
    date: '',
    overhead_category_id: '',
    amount: 0,
    expense_type: 'opex' as 'cogs' | 'opex',
    description: '',
    attachments: [] as File[],
    deleted_attachment_ids: [] as number[],
});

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

const formatTimelineDate = (date: string) =>
    new Date(date).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

const applyFilter = () => {
    router.get(
        route('overheads.data'),
        {
            search: search.value,
            category_id: categoryId.value || undefined,
            month: month.value || undefined,
            year: year.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const debouncedSearch = debounce(applyFilter, 300);
watch(search, () => debouncedSearch());
watch(categoryId, () => applyFilter());
watch(month, () => applyFilter());
watch(year, () => applyFilter());

const monthOptions = [
    { value: '1', label: 'January' },
    { value: '2', label: 'February' },
    { value: '3', label: 'March' },
    { value: '4', label: 'April' },
    { value: '5', label: 'May' },
    { value: '6', label: 'June' },
    { value: '7', label: 'July' },
    { value: '8', label: 'August' },
    { value: '9', label: 'September' },
    { value: '10', label: 'October' },
    { value: '11', label: 'November' },
    { value: '12', label: 'December' },
];

const yearOptions = computed(() => {
    const currentYear = new Date().getFullYear();
    const years = new Set<number>([currentYear, currentYear - 1, currentYear - 2]);

    for (const item of props.overheads.data) {
        years.add(new Date(item.date).getFullYear());
    }

    return Array.from(years).sort((a, b) => b - a).map((item) => String(item));
});

const openCreate = () => {
    createForm.reset();
    createForm.date = new Date().toISOString().split('T')[0];
    createForm.expense_type = 'opex';
    showCreateDialog.value = true;
};

const getDefaultExpenseTypeByCategory = (categoryId: string): 'cogs' | 'opex' | null => {
    const selected = props.categories.find((item) => String(item.id) === String(categoryId));
    return selected?.default_expense_type ?? null;
};

const submitCreate = () => {
    createForm.post(route('overheads.store'), {
        forceFormData: true,
        onSuccess: () => {
            showCreateDialog.value = false;
            createForm.reset();
        },
    });
};

const openEdit = (item: OverheadItem) => {
    editTarget.value = item;
    editForm.date = item.date;
    editForm.overhead_category_id = String(item.category.id);
    editForm.amount = item.amount;
    editForm.expense_type = item.expense_type || 'opex';
    editForm.description = item.description || '';
    editForm.attachments = [];
    editForm.deleted_attachment_ids = [];
    showEditDialog.value = true;
};

watch(
    () => createForm.overhead_category_id,
    (value) => {
        const defaultType = getDefaultExpenseTypeByCategory(value);
        if (defaultType) {
            createForm.expense_type = defaultType;
        }
    }
);

watch(
    () => editForm.overhead_category_id,
    (value) => {
        const defaultType = getDefaultExpenseTypeByCategory(value);
        if (defaultType) {
            editForm.expense_type = defaultType;
        }
    }
);

const submitEdit = () => {
    if (!editTarget.value) return;
    editForm.post(route('overheads.update', editTarget.value.id), {
        forceFormData: true,
        onSuccess: () => {
            showEditDialog.value = false;
            editTarget.value = null;
        },
    });
};

const toggleDeleteAttachment = (id: number) => {
    if (editForm.deleted_attachment_ids.includes(id)) {
        editForm.deleted_attachment_ids = editForm.deleted_attachment_ids.filter((itemId) => itemId !== id);
    } else {
        editForm.deleted_attachment_ids.push(id);
    }
};

const remainingAttachments = computed(() => {
    if (!editTarget.value) return [];
    return editTarget.value.attachments.filter((item) => !editForm.deleted_attachment_ids.includes(item.id));
});

const deleteOverhead = (id: number) => {
    if (!confirm('Hapus data overhead ini?')) return;
    router.delete(route('overheads.destroy', id));
};

const fileUrl = (path: string) => `/storage/${path}`;

const groupedTimeline = computed(() => {
    const groups: Record<string, OverheadItem[]> = {};
    for (const item of props.overheads.data) {
        if (!groups[item.date]) groups[item.date] = [];
        groups[item.date].push(item);
    }

    return Object.keys(groups)
        .sort((a, b) => (a < b ? 1 : -1))
        .map((date) => ({
            date,
            label: formatTimelineDate(date),
            items: groups[date],
            total: groups[date].reduce((sum, item) => sum + item.amount, 0),
        }));
});

const getCategoryStyle = (name: string) => {
    const label = name.toLowerCase();
    if (label.includes('bbm')) return { icon: DollarSign, iconBg: 'bg-blue-100', iconText: 'text-blue-600' };
    if (label.includes('sewa')) return { icon: ReceiptText, iconBg: 'bg-purple-100', iconText: 'text-purple-600' };
    if (label.includes('perbaikan') || label.includes('sparepart')) return { icon: Tag, iconBg: 'bg-orange-100', iconText: 'text-orange-600' };
    if (label.includes('makan')) return { icon: FileText, iconBg: 'bg-emerald-100', iconText: 'text-emerald-600' };
    return { icon: ReceiptText, iconBg: 'bg-slate-100', iconText: 'text-slate-600' };
};
</script>

<template>
    <Head title="Overhead Data" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                            <ReceiptText class="h-8 w-8 text-white" />
                        </div>
                        <div class="text-white">
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Overhead Data</h1>
                            <p class="mt-2 text-lg text-blue-200">Manage daily overhead expenses with real-time records</p>
                        </div>
                    </div>
                    <Button
                        @click="openCreate"
                        class="inline-flex items-center px-6 py-3 text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border border-white/20 hover:bg-white/20 transition-all duration-300"
                    >
                        <Plus class="h-5 w-5 mr-2" />
                        Add Overhead
                    </Button>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <Search class="h-5 w-5 text-blue-600" />
                        </div>
                        <span>Search & Filter</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                        <Input v-model="search" placeholder="Search description/category..." class="w-full" />
                        <select v-model="categoryId" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">All categories</option>
                            <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                                {{ category.name }}
                            </option>
                        </select>
                        <select v-model="month" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">All months</option>
                            <option v-for="item in monthOptions" :key="item.value" :value="item.value">{{ item.label }}</option>
                        </select>
                        <select v-model="year" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">All years</option>
                            <option v-for="item in yearOptions" :key="item" :value="item">{{ item }}</option>
                        </select>
                    </div>
                </CardContent>
            </Card>

            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-emerald-500/10 hover:shadow-2xl hover:shadow-emerald-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl overflow-hidden">
                <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                    <CardTitle class="text-xl font-semibold text-gray-800">Overhead Records</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="groupedTimeline.length > 0" class="max-h-[70vh] overflow-y-auto px-4 sm:px-6 py-5 space-y-6">
                        <div v-for="group in groupedTimeline" :key="group.date" class="space-y-3">
                            <div class="sticky top-0 z-10 -mx-2 px-2 py-2 bg-white/90 backdrop-blur-sm border-b border-slate-200">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                                        <Calendar class="h-4 w-4 text-indigo-500" />
                                        {{ group.label }}
                                    </div>
                                    <div class="text-xs sm:text-sm font-mono font-semibold text-slate-800 bg-slate-100 border border-slate-200 rounded-md px-2 py-1">
                                        Total: {{ formatCurrency(group.total) }}
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <div
                                    v-for="item in group.items"
                                    :key="item.id"
                                    class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:shadow-md transition-all duration-300"
                                >
                                    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                                        <div class="flex items-start gap-3 min-w-0">
                                            <div :class="['h-10 w-10 rounded-lg flex items-center justify-center shrink-0', getCategoryStyle(item.category.name).iconBg]">
                                                <component :is="getCategoryStyle(item.category.name).icon" :class="['h-5 w-5', getCategoryStyle(item.category.name).iconText]" />
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <Badge :style="{ backgroundColor: item.category.color, color: '#fff' }" class="rounded-full">
                                                        {{ item.category.name }}
                                                    </Badge>
                                                    <span class="text-xs text-slate-500">{{ formatDate(item.date) }}</span>
                                                </div>
                                                <p class="mt-2 text-sm text-slate-700 leading-relaxed">
                                                    {{ item.description || 'Tidak ada keterangan.' }}
                                                </p>
                                                <div v-if="item.attachments.length > 0" class="mt-3 flex flex-wrap gap-2">
                                                    <a
                                                        v-for="attachment in item.attachments"
                                                        :key="attachment.id"
                                                        :href="fileUrl(attachment.file_path)"
                                                        target="_blank"
                                                        class="inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs text-blue-700 hover:bg-blue-100 transition"
                                                    >
                                                        <Paperclip class="h-3 w-3 mr-1" />
                                                        {{ attachment.original_name }}
                                                    </a>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex flex-col items-end gap-3">
                                            <p class="font-mono text-lg font-bold text-slate-900 whitespace-nowrap">
                                                {{ formatCurrency(item.amount) }}
                                            </p>
                                            <div class="flex justify-end gap-2">
                                                <Button size="sm" variant="outline" @click="openEdit(item)" class="bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 transition-all duration-300 hover:scale-105">
                                                    <Pencil class="h-4 w-4" />
                                                </Button>
                                                <Button size="sm" variant="destructive" @click="deleteOverhead(item.id)" class="bg-red-50 border-red-200 text-red-700 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105">
                                                    <Trash2 class="h-4 w-4" />
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center space-y-4">
                            <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
                                <ReceiptText class="h-10 w-10 text-gray-400" />
                            </div>
                            <div>
                                <h3 class="text-lg font-medium text-gray-700 mb-2">No overhead records found</h3>
                                <p class="text-gray-500">Try adjusting search/filter or add a new overhead record.</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog :open="showCreateDialog" @update:open="showCreateDialog = $event">
            <DialogContent class="max-w-xl">
                <DialogHeader>
                    <DialogTitle>Add Overhead</DialogTitle>
                    <DialogDescription>Input overhead data with multiple attachments.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <div>
                        <Label>Date</Label>
                        <Input v-model="createForm.date" type="date" />
                    </div>
                    <div>
                        <Label>Category</Label>
                        <select v-model="createForm.overhead_category_id" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">Select category</option>
                            <option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option>
                        </select>
                    </div>
                    <div>
                        <Label>Amount</Label>
                        <Input v-model.number="createForm.amount" type="number" min="1" />
                    </div>
                    <div>
                        <Label>Expense Type</Label>
                        <select v-model="createForm.expense_type" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="opex">Biaya Umum & Administratif (OPEX)</option>
                            <option value="cogs">Biaya Pokok Pendapatan (COGS/HPP)</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-1">Gunakan COGS jika overhead ini termasuk biaya pokok (mis. biaya langsung operasional).</p>
                    </div>
                    <div>
                        <Label>Keterangan</Label>
                        <Textarea v-model="createForm.description" />
                    </div>
                    <div>
                        <Label>Attachments (Multiple)</Label>
                        <Input
                            type="file"
                            multiple
                            @change="createForm.attachments = Array.from(($event.target as HTMLInputElement).files || [])"
                        />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="showCreateDialog = false">Cancel</Button>
                    <Button @click="submitCreate" :disabled="createForm.processing">Save</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog :open="showEditDialog" @update:open="showEditDialog = $event">
            <DialogContent class="max-w-xl">
                <DialogHeader>
                    <DialogTitle>Edit Overhead</DialogTitle>
                    <DialogDescription>Update data and manage attachments.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <div>
                        <Label>Date</Label>
                        <Input v-model="editForm.date" type="date" />
                    </div>
                    <div>
                        <Label>Category</Label>
                        <select v-model="editForm.overhead_category_id" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">Select category</option>
                            <option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option>
                        </select>
                    </div>
                    <div>
                        <Label>Amount</Label>
                        <Input v-model.number="editForm.amount" type="number" min="1" />
                    </div>
                    <div>
                        <Label>Expense Type</Label>
                        <select v-model="editForm.expense_type" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="opex">Biaya Umum & Administratif (OPEX)</option>
                            <option value="cogs">Biaya Pokok Pendapatan (COGS/HPP)</option>
                        </select>
                    </div>
                    <div>
                        <Label>Keterangan</Label>
                        <Textarea v-model="editForm.description" />
                    </div>

                    <div>
                        <Label>Current Attachments</Label>
                        <div class="space-y-2 mt-2">
                            <div
                                v-for="attachment in remainingAttachments"
                                :key="attachment.id"
                                class="flex items-center justify-between border rounded-md px-3 py-2"
                            >
                                <a :href="fileUrl(attachment.file_path)" target="_blank" class="text-sm text-blue-600 hover:underline flex items-center">
                                    <Download class="h-3 w-3 mr-1" />
                                    {{ attachment.original_name }}
                                </a>
                                <Button size="sm" variant="destructive" @click="toggleDeleteAttachment(attachment.id)">Remove</Button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <Label>Add New Attachments (Multiple)</Label>
                        <Input
                            type="file"
                            multiple
                            @change="editForm.attachments = Array.from(($event.target as HTMLInputElement).files || [])"
                        />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="showEditDialog = false">Cancel</Button>
                    <Button @click="submitEdit" :disabled="editForm.processing">Update</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>


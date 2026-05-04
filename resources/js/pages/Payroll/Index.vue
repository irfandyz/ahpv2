<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Plus, Pencil, Trash2 } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface PayrollItem {
    id: number;
    month: number;
    year: number;
    basic_salary: number;
    allowance: number;
    insurance: number;
    status: 'draft' | 'paid';
    total_take_home: number;
    employee: { id: number; name: string };
    position: { id: number; name: string };
}

interface Props {
    payrolls: { data: PayrollItem[] };
    filters: { month: number; year: number; status?: string };
}

const props = defineProps<Props>();
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Overhead Management', href: '/overheads/analytics' },
    { title: 'Payroll', href: '/payrolls' },
];

const month = ref(String(props.filters.month));
const year = ref(String(props.filters.year));
const status = ref(props.filters.status || '');
const showEditDialog = ref(false);
const editTarget = ref<PayrollItem | null>(null);

const generateForm = useForm({
    month: props.filters.month,
    year: props.filters.year,
});

const editForm = useForm({
    basic_salary: 0,
    allowance: 0,
    insurance: 0,
    status: 'draft' as 'draft' | 'paid',
});

const formatCurrency = (amount: number) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
}).format(amount);

const monthLabel = (value: number) => new Date(2000, value - 1, 1).toLocaleDateString('id-ID', { month: 'long' });

const applyFilter = () => {
    router.get(route('payrolls.index'), {
        month: Number(month.value),
        year: Number(year.value),
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};

watch([month, year, status], applyFilter);

const generatePayroll = () => {
    generateForm.month = Number(month.value);
    generateForm.year = Number(year.value);
    generateForm.post(route('payrolls.generate'));
};

const openEdit = (item: PayrollItem) => {
    editTarget.value = item;
    editForm.basic_salary = item.basic_salary;
    editForm.allowance = item.allowance;
    editForm.insurance = item.insurance;
    editForm.status = item.status;
    showEditDialog.value = true;
};

const submitEdit = () => {
    if (!editTarget.value) return;
    editForm.put(route('payrolls.update', editTarget.value.id), {
        onSuccess: () => {
            showEditDialog.value = false;
            editTarget.value = null;
        },
    });
};

const deletePayroll = (id: number) => {
    if (!confirm('Hapus payroll ini?')) return;
    router.delete(route('payrolls.destroy', id));
};
</script>

<template>
    <Head title="Payroll" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Payroll</h1>
                    <p class="text-sm text-slate-500">Generate payroll bulanan berbasis snapshot data employee.</p>
                </div>
                <Button @click="generatePayroll" :disabled="generateForm.processing">
                    <Plus class="h-4 w-4 mr-2" />Generate Payroll
                </Button>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Filter Periode</CardTitle>
                </CardHeader>
                <CardContent class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <Label>Month</Label>
                        <select v-model="month" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option v-for="m in 12" :key="m" :value="String(m)">{{ monthLabel(m) }}</option>
                        </select>
                    </div>
                    <div>
                        <Label>Year</Label>
                        <Input v-model="year" type="number" min="2000" max="2100" />
                    </div>
                    <div>
                        <Label>Status</Label>
                        <select v-model="status" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">All</option>
                            <option value="draft">Draft</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <p class="text-xs text-slate-500">Generate akan membuat payroll untuk semua employee active di periode ini.</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Payroll List</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 border-b">
                                <tr>
                                    <th class="px-4 py-3 text-left">Employee</th>
                                    <th class="px-4 py-3 text-left">Position</th>
                                    <th class="px-4 py-3 text-left">Period</th>
                                    <th class="px-4 py-3 text-right">Basic</th>
                                    <th class="px-4 py-3 text-right">Allowance</th>
                                    <th class="px-4 py-3 text-right">Insurance</th>
                                    <th class="px-4 py-3 text-right">Take Home</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in payrolls.data" :key="item.id" class="border-b">
                                    <td class="px-4 py-3">{{ item.employee?.name || '-' }}</td>
                                    <td class="px-4 py-3">{{ item.position?.name || '-' }}</td>
                                    <td class="px-4 py-3">{{ monthLabel(item.month) }} {{ item.year }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(item.basic_salary) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(item.allowance) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(item.insurance) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(item.total_take_home) }}</td>
                                    <td class="px-4 py-3">
                                        <span :class="item.status === 'paid' ? 'text-emerald-600' : 'text-slate-600'">{{ item.status }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <Button size="sm" variant="outline" @click="openEdit(item)"><Pencil class="h-4 w-4" /></Button>
                                            <Button size="sm" variant="destructive" @click="deletePayroll(item.id)"><Trash2 class="h-4 w-4" /></Button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="payrolls.data.length === 0">
                                    <td colspan="9" class="px-4 py-8 text-center text-slate-500">No payroll data on selected period.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog :open="showEditDialog" @update:open="showEditDialog = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Edit Payroll</DialogTitle>
                    <DialogDescription>Ubah nilai snapshot payroll untuk periode ini.</DialogDescription>
                </DialogHeader>
                <div class="space-y-3">
                    <div><Label>Basic Salary</Label><Input v-model.number="editForm.basic_salary" type="number" min="0" /></div>
                    <div><Label>Allowance</Label><Input v-model.number="editForm.allowance" type="number" min="0" /></div>
                    <div><Label>Insurance</Label><Input v-model.number="editForm.insurance" type="number" min="0" /></div>
                    <div>
                        <Label>Status</Label>
                        <select v-model="editForm.status" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="draft">Draft</option>
                            <option value="paid">Paid</option>
                        </select>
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


<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { debounce } from 'lodash-es';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Plus, Pencil, Trash2, Users, BriefcaseBusiness } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface Position {
    id: number;
    name: string;
    description?: string | null;
}

interface Employee {
    id: number;
    name: string;
    position_id: number;
    salary: number;
    allowance: number;
    insurance: number;
    status: 'active' | 'inactive';
    position: Position;
}

interface Props {
    employees: { data: Employee[] };
    positions: Position[];
    filters: { search: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Overhead Management', href: '/overheads/analytics' },
    { title: 'Employee Data', href: '/employees' },
];

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const showEmployeeDialog = ref(false);
const showPositionDialog = ref(false);
const employeeEditId = ref<number | null>(null);
const positionEditId = ref<number | null>(null);

const employeeForm = useForm({
    name: '',
    position_id: '',
    salary: 0,
    allowance: 0,
    insurance: 0,
    status: 'active' as 'active' | 'inactive',
});

const positionForm = useForm({
    name: '',
    description: '',
});

const applyFilter = () => {
    router.get(route('employees.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};

watch(search, debounce(applyFilter, 300));
watch(status, applyFilter);

const formatCurrency = (amount: number) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
}).format(amount);

const openCreateEmployee = () => {
    employeeEditId.value = null;
    employeeForm.reset();
    employeeForm.status = 'active';
    showEmployeeDialog.value = true;
};

const openEditEmployee = (employee: Employee) => {
    employeeEditId.value = employee.id;
    employeeForm.name = employee.name;
    employeeForm.position_id = String(employee.position_id);
    employeeForm.salary = employee.salary;
    employeeForm.allowance = employee.allowance;
    employeeForm.insurance = employee.insurance;
    employeeForm.status = employee.status;
    showEmployeeDialog.value = true;
};

const submitEmployee = () => {
    if (employeeEditId.value) {
        employeeForm.put(route('employees.update', employeeEditId.value), {
            onSuccess: () => { showEmployeeDialog.value = false; },
        });
        return;
    }

    employeeForm.post(route('employees.store'), {
        onSuccess: () => { showEmployeeDialog.value = false; },
    });
};

const deleteEmployee = (id: number) => {
    if (!confirm('Hapus employee ini?')) return;
    router.delete(route('employees.destroy', id));
};

const openCreatePosition = () => {
    positionEditId.value = null;
    positionForm.reset();
};

const openEditPosition = (position: Position) => {
    positionEditId.value = position.id;
    positionForm.name = position.name;
    positionForm.description = position.description || '';
};

const submitPosition = () => {
    if (positionEditId.value) {
        positionForm.put(route('employees.positions.update', positionEditId.value));
        return;
    }
    positionForm.post(route('employees.positions.store'));
};

const deletePosition = (id: number) => {
    if (!confirm('Hapus position ini?')) return;
    router.delete(route('employees.positions.destroy', id));
};

const totalTakeHome = computed(() =>
    props.employees.data.reduce((sum, item) => sum + item.salary + item.allowance - item.insurance, 0)
);
</script>

<template>
    <Head title="Employee Data" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Employee Data</h1>
                    <p class="text-sm text-slate-500">Master data employee dan position untuk payroll.</p>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" @click="showPositionDialog = true">
                        <BriefcaseBusiness class="h-4 w-4 mr-2" />Manage Positions
                    </Button>
                    <Button @click="openCreateEmployee">
                        <Plus class="h-4 w-4 mr-2" />Add Employee
                    </Button>
                </div>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Filter</CardTitle>
                </CardHeader>
                <CardContent class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <Input v-model="search" placeholder="Search employee / position..." />
                    <select v-model="status" class="h-10 rounded-md border border-slate-200 px-3 text-sm">
                        <option value="">All status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <div class="text-sm text-slate-600 flex items-center justify-end">Total THP (shown): {{ formatCurrency(totalTakeHome) }}</div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Employee List</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 border-b">
                                <tr>
                                    <th class="px-4 py-3 text-left">Name</th>
                                    <th class="px-4 py-3 text-left">Position</th>
                                    <th class="px-4 py-3 text-right">Salary</th>
                                    <th class="px-4 py-3 text-right">Allowance</th>
                                    <th class="px-4 py-3 text-right">Insurance</th>
                                    <th class="px-4 py-3 text-right">Take Home</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="employee in employees.data" :key="employee.id" class="border-b">
                                    <td class="px-4 py-3">{{ employee.name }}</td>
                                    <td class="px-4 py-3">{{ employee.position?.name || '-' }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(employee.salary) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(employee.allowance) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatCurrency(employee.insurance) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatCurrency(employee.salary + employee.allowance - employee.insurance) }}</td>
                                    <td class="px-4 py-3">
                                        <span :class="employee.status === 'active' ? 'text-emerald-600' : 'text-slate-500'">{{ employee.status }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <Button size="sm" variant="outline" @click="openEditEmployee(employee)"><Pencil class="h-4 w-4" /></Button>
                                            <Button size="sm" variant="destructive" @click="deleteEmployee(employee.id)"><Trash2 class="h-4 w-4" /></Button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="employees.data.length === 0">
                                    <td colspan="8" class="px-4 py-8 text-center text-slate-500">No employee data.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog :open="showEmployeeDialog" @update:open="showEmployeeDialog = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ employeeEditId ? 'Edit Employee' : 'Add Employee' }}</DialogTitle>
                    <DialogDescription>Kelola data dasar employee untuk payroll.</DialogDescription>
                </DialogHeader>
                <div class="space-y-3">
                    <div><Label>Name</Label><Input v-model="employeeForm.name" /></div>
                    <div>
                        <Label>Position</Label>
                        <select v-model="employeeForm.position_id" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="">Select position</option>
                            <option v-for="position in positions" :key="position.id" :value="String(position.id)">{{ position.name }}</option>
                        </select>
                    </div>
                    <div><Label>Salary</Label><Input v-model.number="employeeForm.salary" type="number" min="0" /></div>
                    <div><Label>Allowance</Label><Input v-model.number="employeeForm.allowance" type="number" min="0" /></div>
                    <div><Label>Insurance</Label><Input v-model.number="employeeForm.insurance" type="number" min="0" /></div>
                    <div>
                        <Label>Status</Label>
                        <select v-model="employeeForm.status" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="showEmployeeDialog = false">Cancel</Button>
                    <Button @click="submitEmployee" :disabled="employeeForm.processing">Save</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog :open="showPositionDialog" @update:open="showPositionDialog = $event">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Manage Positions</DialogTitle>
                    <DialogDescription>CRUD data position untuk employee.</DialogDescription>
                </DialogHeader>
                <div class="border rounded-lg p-3 space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        <Input v-model="positionForm.name" placeholder="Position name" />
                        <Input v-model="positionForm.description" placeholder="Description (optional)" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <Button variant="outline" @click="openCreatePosition">Reset</Button>
                        <Button @click="submitPosition" :disabled="positionForm.processing">{{ positionEditId ? 'Update Position' : 'Add Position' }}</Button>
                    </div>
                </div>
                <div class="max-h-80 overflow-auto border rounded-lg">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b">
                            <tr>
                                <th class="px-3 py-2 text-left">Name</th>
                                <th class="px-3 py-2 text-left">Description</th>
                                <th class="px-3 py-2 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="position in positions" :key="position.id" class="border-b">
                                <td class="px-3 py-2">{{ position.name }}</td>
                                <td class="px-3 py-2">{{ position.description || '-' }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button size="sm" variant="outline" @click="openEditPosition(position)"><Pencil class="h-4 w-4" /></Button>
                                        <Button size="sm" variant="destructive" @click="deletePosition(position.id)"><Trash2 class="h-4 w-4" /></Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="positions.length === 0">
                                <td colspan="3" class="px-3 py-6 text-center text-slate-500">No positions yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>


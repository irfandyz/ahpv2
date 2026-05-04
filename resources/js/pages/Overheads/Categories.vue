<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { debounce } from 'lodash-es';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Plus, Pencil, Trash2, Search, Tags, Tag, Palette, CircleCheck, DollarSign } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface Category {
    id: number;
    name: string;
    color: string;
    default_expense_type: 'cogs' | 'opex';
    is_active: boolean;
}

interface Props {
    categories: {
        data: Category[];
    };
    filters: {
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Overhead Management', href: '/overheads/analytics' },
    { title: 'Categories', href: '/overhead-categories' },
];

const search = ref(props.filters.search || '');
const showCreateDialog = ref(false);
const showEditDialog = ref(false);
const editTarget = ref<Category | null>(null);

const createForm = useForm({
    name: '',
    color: '#3B82F6',
    default_expense_type: 'opex' as 'cogs' | 'opex',
    is_active: true,
});

const editForm = useForm({
    name: '',
    color: '#3B82F6',
    default_expense_type: 'opex' as 'cogs' | 'opex',
    is_active: true,
});

const applySearch = debounce(() => {
    router.get(route('overhead-categories.index'), { search: search.value }, { preserveState: true, replace: true });
}, 300);

watch(search, applySearch);

const submitCreate = () => {
    createForm.post(route('overhead-categories.store'), {
        onSuccess: () => {
            showCreateDialog.value = false;
            createForm.reset();
            createForm.color = '#3B82F6';
            createForm.default_expense_type = 'opex';
            createForm.is_active = true;
        },
    });
};

const openEdit = (category: Category) => {
    editTarget.value = category;
    editForm.name = category.name;
    editForm.color = category.color;
    editForm.default_expense_type = category.default_expense_type;
    editForm.is_active = category.is_active;
    showEditDialog.value = true;
};

const submitEdit = () => {
    if (!editTarget.value) return;
    editForm.put(route('overhead-categories.update', editTarget.value.id), {
        onSuccess: () => {
            showEditDialog.value = false;
            editTarget.value = null;
        },
    });
};

const deleteCategory = (id: number) => {
    if (!confirm('Hapus category ini?')) return;
    router.delete(route('overhead-categories.destroy', id));
};
</script>

<template>
    <Head title="Overhead Categories" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                            <Tags class="h-8 w-8 text-white" />
                        </div>
                        <div class="text-white">
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Overhead Categories</h1>
                            <p class="mt-2 text-lg text-blue-200">Manage expense categories and color labels</p>
                        </div>
                    </div>
                    <Button
                        @click="showCreateDialog = true"
                        class="inline-flex items-center px-6 py-3 text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border border-white/20 hover:bg-white/20 transition-all duration-300"
                    >
                        <Plus class="h-5 w-5 mr-2" />
                        Add Category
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
                        <span>Search Categories</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <Input v-model="search" placeholder="Search categories..." class="md:max-w-sm" />
                </CardContent>
            </Card>

            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl shadow-emerald-500/10 hover:shadow-2xl hover:shadow-emerald-500/20 transition-all duration-500 hover:-translate-y-1 rounded-2xl overflow-hidden">
                <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200/50">
                    <CardTitle class="text-xl font-semibold text-gray-800">Category List</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100/50 border-b border-slate-200/50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <Tag class="h-4 w-4 text-gray-500" />
                                            <span>Name</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <Palette class="h-4 w-4 text-gray-500" />
                                            <span>Color</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <DollarSign class="h-4 w-4 text-gray-500" />
                                            <span>Default Type</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-2">
                                            <CircleCheck class="h-4 w-4 text-gray-500" />
                                            <span>Status</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-100">
                                <tr v-for="category in categories.data" :key="category.id" class="hover:bg-gradient-to-r hover:from-blue-50/50 hover:to-indigo-50/50 transition-all duration-300 group">
                                    <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ category.name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="inline-block h-3 w-3 rounded-full" :style="{ backgroundColor: category.color }"></span>
                                            {{ category.color }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium',
                                                category.default_expense_type === 'cogs'
                                                    ? 'border-orange-200 bg-orange-50 text-orange-700'
                                                    : 'border-blue-200 bg-blue-50 text-blue-700',
                                            ]"
                                        >
                                            {{ category.default_expense_type === 'cogs' ? 'COGS' : 'OPEX' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="category.is_active ? 'text-emerald-600' : 'text-slate-500'">
                                            {{ category.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex justify-end gap-2">
                                            <Button size="sm" variant="outline" @click="openEdit(category)" class="bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 transition-all duration-300 hover:scale-105">
                                                <Pencil class="h-4 w-4" />
                                            </Button>
                                            <Button size="sm" variant="destructive" @click="deleteCategory(category.id)" class="bg-red-50 border-red-200 text-red-700 hover:bg-red-100 hover:border-red-300 transition-all duration-300 hover:scale-105">
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="categories.data.length === 0">
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center space-y-4">
                                            <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
                                                <Tags class="h-10 w-10 text-gray-400" />
                                            </div>
                                            <div>
                                                <h3 class="text-lg font-medium text-gray-700 mb-2">No categories found</h3>
                                                <p class="text-gray-500">Try another keyword or create a new category.</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog :open="showCreateDialog" @update:open="showCreateDialog = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Add Category</DialogTitle>
                    <DialogDescription>Create a new overhead category.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <div>
                        <Label>Name</Label>
                        <Input v-model="createForm.name" />
                    </div>
                    <div>
                        <Label>Color</Label>
                        <Input v-model="createForm.color" type="color" class="h-10" />
                    </div>
                    <div>
                        <Label>Default Expense Type</Label>
                        <select v-model="createForm.default_expense_type" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="opex">OPEX (Biaya Umum & Administratif)</option>
                            <option value="cogs">COGS (Biaya Pokok Pendapatan)</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="active-create" v-model="createForm.is_active" type="checkbox" />
                        <Label for="active-create">Active</Label>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="showCreateDialog = false">Cancel</Button>
                    <Button @click="submitCreate" :disabled="createForm.processing">Save</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog :open="showEditDialog" @update:open="showEditDialog = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Edit Category</DialogTitle>
                    <DialogDescription>Update category details.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4">
                    <div>
                        <Label>Name</Label>
                        <Input v-model="editForm.name" />
                    </div>
                    <div>
                        <Label>Color</Label>
                        <Input v-model="editForm.color" type="color" class="h-10" />
                    </div>
                    <div>
                        <Label>Default Expense Type</Label>
                        <select v-model="editForm.default_expense_type" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option value="opex">OPEX (Biaya Umum & Administratif)</option>
                            <option value="cogs">COGS (Biaya Pokok Pendapatan)</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="active-edit" v-model="editForm.is_active" type="checkbox" />
                        <Label for="active-edit">Active</Label>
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


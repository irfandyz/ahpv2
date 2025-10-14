<template>
    <AppSidebarLayout>
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Overhead Categories</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Manage overhead expense categories</p>
            </div>
            <Link
                :href="route('overhead-categories.create')"
                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
            >
                <Plus class="w-4 h-4 mr-2" />
                Add Category
            </Link>
        </div>

        <!-- Search -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-6">
            <div class="max-w-md">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Search Categories</label>
                <input
                    v-model="filters.search"
                    type="text"
                    placeholder="Search categories..."
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                    @input="debouncedSearch"
                />
            </div>
        </div>

        <!-- Categories Table -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Name
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Description
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Overhead Count
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Total Amount
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-if="categories.data.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center">
                                    <Tag class="w-12 h-12 text-gray-300 dark:text-gray-600 mb-4" />
                                    <p class="text-lg font-medium mb-2">No categories found</p>
                                    <p class="text-sm">Get started by creating your first category.</p>
                                    <Link
                                        :href="route('overhead-categories.create')"
                                        class="mt-4 inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                                    >
                                        <Plus class="w-4 h-4 mr-2" />
                                        Add Category
                                    </Link>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="category in categories.data" :key="category.id" class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ category.name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white">
                                    {{ category.description || '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ category.overheads_count }} overheads
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                {{ formatCurrency(category.overheads_sum_amount || 0) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <Link
                                        :href="route('overhead-categories.show', category.id)"
                                        class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300"
                                    >
                                        View
                                    </Link>
                                    <Link
                                        :href="route('overhead-categories.edit', category.id)"
                                        class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        @click="confirmDelete(category)"
                                        class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="categories.data.length > 0" class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <Pagination :links="categories.links" />
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Dialog v-model:open="showDeleteModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete Category</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ selectedCategory?.name }}"? 
                        <span v-if="selectedCategory?.overheads_count > 0" class="text-red-600 font-medium">
                            This category has {{ selectedCategory.overheads_count }} overhead(s) and cannot be deleted.
                        </span>
                        <span v-else>This action cannot be undone.</span>
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="showDeleteModal = false">Cancel</Button>
                    <Button 
                        variant="destructive" 
                        @click="deleteCategory" 
                        :disabled="isDeleting || (selectedCategory?.overheads_count || 0) > 0"
                    >
                        <Loader2 v-if="isDeleting" class="w-4 h-4 mr-2 animate-spin" />
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppSidebarLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppSidebarLayout from '@/layouts/app/AppSidebarLayout.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Plus, Tag, Loader2 } from 'lucide-vue-next';
import { debounce } from 'lodash';

interface Category {
    id: number;
    name: string;
    description?: string;
    overheads_count: number;
    overheads_sum_amount: number;
}

interface Props {
    categories: {
        data: Category[];
        links: any[];
    };
    filters: {
        search?: string;
    };
}

const props = defineProps<Props>();

const filters = ref({ ...props.filters });
const showDeleteModal = ref(false);
const selectedCategory = ref<Category | null>(null);
const isDeleting = ref(false);

// Debounced search
const debouncedSearch = debounce(() => {
    router.get(route('overhead-categories.index'), filters.value, {
        preserveState: true,
        replace: true,
    });
}, 500);

const formatCurrency = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const confirmDelete = (category: Category) => {
    selectedCategory.value = category;
    showDeleteModal.value = true;
};

const deleteCategory = () => {
    if (!selectedCategory.value) return;
    
    isDeleting.value = true;
    router.delete(route('overhead-categories.destroy', selectedCategory.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            selectedCategory.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

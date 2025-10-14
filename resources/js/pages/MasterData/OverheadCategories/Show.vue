<template>
    <AppSidebarLayout>
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ category.name }}</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Category Details</p>
            </div>
            <div class="flex items-center space-x-3">
                <Link
                    :href="route('overhead-categories.edit', category.id)"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                >
                    <Edit class="w-4 h-4 mr-2" />
                    Edit
                </Link>
                <Link
                    :href="route('overhead-categories.index')"
                    class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg transition-colors duration-200"
                >
                    <ArrowLeft class="w-4 h-4 mr-2" />
                    Back to Categories
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Category Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Category Information</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Name</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ category.name }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Description</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ category.description || 'No description provided' }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Created At</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ formatDateTime(category.created_at) }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Updated At</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ formatDateTime(category.updated_at) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Overheads List -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Overheads in this Category</h2>
                    
                    <div v-if="category.overheads && category.overheads.length > 0" class="space-y-4">
                        <div
                            v-for="overhead in category.overheads"
                            :key="overhead.id"
                            class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <h3 class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ overhead.name }}
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        {{ formatDate(overhead.date) }} • {{ formatCurrency(overhead.amount) }}
                                    </p>
                                    <p v-if="overhead.description" class="text-xs text-gray-600 dark:text-gray-300 mt-1">
                                        {{ overhead.description }}
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        by {{ overhead.approver.name }}
                                    </span>
                                    <Link
                                        :href="route('overheads.show', overhead.id)"
                                        class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300 text-xs"
                                    >
                                        View
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div v-else class="text-center py-8">
                        <Receipt class="w-12 h-12 text-gray-300 dark:text-gray-600 mx-auto mb-4" />
                        <p class="text-gray-500 dark:text-gray-400">No overheads in this category yet.</p>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Statistics -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Statistics</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Total Overheads</label>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ category.overheads?.length || 0 }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Total Amount</label>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">
                                {{ formatCurrency(category.overheads?.reduce((sum, overhead) => sum + overhead.amount, 0) || 0) }}
                            </p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Average Amount</label>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ formatCurrency(
                                    category.overheads?.length > 0 
                                        ? category.overheads.reduce((sum, overhead) => sum + overhead.amount, 0) / category.overheads.length 
                                        : 0
                                ) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Actions</h2>
                    
                    <div class="space-y-3">
                        <Link
                            :href="route('overhead-categories.edit', category.id)"
                            class="w-full inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                        >
                            <Edit class="w-4 h-4 mr-2" />
                            Edit Category
                        </Link>
                        
                        <button
                            @click="confirmDelete"
                            class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                        >
                            <Trash2 class="w-4 h-4 mr-2" />
                            Delete Category
                        </button>
                        
                        <Link
                            :href="route('overhead-categories.index')"
                            class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg transition-colors duration-200"
                        >
                            <ArrowLeft class="w-4 h-4 mr-2" />
                            Back to List
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Dialog v-model:open="showDeleteModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete Category</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ category.name }}"? 
                        <span v-if="category.overheads && category.overheads.length > 0" class="text-red-600 font-medium">
                            This category has {{ category.overheads.length }} overhead(s) and cannot be deleted.
                        </span>
                        <span v-else>This action cannot be undone.</span>
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="showDeleteModal = false">Cancel</Button>
                    <Button 
                        variant="destructive" 
                        @click="deleteCategory" 
                        :disabled="isDeleting || (category.overheads?.length || 0) > 0"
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
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { ArrowLeft, Edit, Trash2, Receipt, Loader2 } from 'lucide-vue-next';

interface Overhead {
    id: number;
    name: string;
    description?: string;
    date: string;
    amount: number;
    approver: {
        id: number;
        name: string;
    };
}

interface Category {
    id: number;
    name: string;
    description?: string;
    overheads?: Overhead[];
    created_at: string;
    updated_at: string;
}

interface Props {
    category: Category;
}

const props = defineProps<Props>();

const showDeleteModal = ref(false);
const isDeleting = ref(false);

const formatCurrency = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const formatDate = (date: string): string => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const formatDateTime = (date: string): string => {
    return new Date(date).toLocaleString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const confirmDelete = () => {
    showDeleteModal.value = true;
};

const deleteCategory = () => {
    isDeleting.value = true;
    router.delete(route('overhead-categories.destroy', props.category.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <AppSidebarLayout>
        <div class="p-12">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ overhead.name }}</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Overhead Details</p>
            </div>
            <div class="flex items-center space-x-3">
                <Link
                    v-if="overhead.can_be_edited_by"
                    :href="route('overheads.edit', overhead.id)"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                >
                    <Edit class="w-4 h-4 mr-2" />
                    Edit
                </Link>
                <Link
                    :href="route('overheads.index')"
                    class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg transition-colors duration-200"
                >
                    <ArrowLeft class="w-4 h-4 mr-2" />
                    Back to Overheads
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Basic Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Name</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ overhead.name }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Category</label>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                {{ overhead.category.name }}
                            </span>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Date</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ formatDate(overhead.date) }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Amount</label>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ formatCurrency(overhead.amount) }}</p>
                        </div>
                    </div>
                    
                    <div v-if="overhead.description" class="mt-6">
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Description</label>
                        <p class="text-sm text-gray-900 dark:text-white">{{ overhead.description }}</p>
                    </div>
                </div>

                <!-- Attachments -->
                <div v-if="overhead.images && overhead.images.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Attachments</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div
                            v-for="(image, index) in overhead.images"
                            :key="index"
                            class="relative group border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden hover:shadow-md transition-shadow duration-200"
                        >
                            <!-- Image Preview -->
                            <div v-if="isImageFile(image.image)" class="aspect-video bg-gray-100 dark:bg-gray-700">
                                <img
                                    :src="image.image_url || getImageUrl(image.image)"
                                    :alt="`Attachment ${index + 1}`"
                                    class="w-full h-full object-cover cursor-pointer"
                                    @click="openPreview(index)"
                                    @error="handleImageError"
                                    @load="handleImageLoad"
                                />
                            </div>
                            
                            <!-- Document Preview -->
                            <div v-else class="aspect-video bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                                <div class="text-center">
                                    <FileText class="w-8 h-8 text-gray-400 mx-auto mb-2" />
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Document</p>
                                </div>
                            </div>
                            
                            <!-- Overlay -->
                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all duration-200 flex items-center justify-center">
                                <button
                                    @click="openPreview(index)"
                                    class="opacity-0 group-hover:opacity-100 bg-white dark:bg-gray-800 rounded-full p-2 shadow-lg transition-all duration-200"
                                >
                                    <Eye class="w-4 h-4 text-gray-600 dark:text-gray-400" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Approval Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Approval Information</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Approved By</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ overhead.approver.name }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Created At</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ formatDateTime(overhead.created_at) }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Updated At</label>
                            <p class="text-sm text-gray-900 dark:text-white">{{ formatDateTime(overhead.updated_at) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Actions</h2>
                    
                    <div class="space-y-3">
                        <Link
                            v-if="overhead.can_be_edited_by"
                            :href="route('overheads.edit', overhead.id)"
                            class="w-full inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                        >
                            <Edit class="w-4 h-4 mr-2" />
                            Edit Overhead
                        </Link>
                        
                        <button
                            v-if="overhead.can_be_deleted_by"
                            @click="confirmDelete"
                            class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                        >
                            <Trash2 class="w-4 h-4 mr-2" />
                            Delete Overhead
                        </button>
                        
                        <Link
                            :href="route('overheads.index')"
                            class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg transition-colors duration-200"
                        >
                            <ArrowLeft class="w-4 h-4 mr-2" />
                            Back to List
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
        <!-- Lightbox Modal -->
        <div
            v-if="showPreviewModal"
            class="fixed inset-0 bg-black bg-opacity-90 z-50 flex items-center justify-center p-4"
            @click="closePreview"
        >
            <div class="relative max-w-4xl max-h-full">
                <button
                    @click="closePreview"
                    class="absolute -top-12 right-0 text-white hover:text-gray-300 transition-colors"
                >
                    <X class="w-8 h-8" />
                </button>
                
                <!-- Image in Lightbox -->
                <img
                    v-if="currentPreviewImage && isImageFile(currentPreviewImage.image)"
                    :src="currentPreviewImage.image_url || getImageUrl(currentPreviewImage.image)"
                    :alt="`Attachment ${currentImageIndex + 1}`"
                    class="max-w-full max-h-full object-contain rounded-lg"
                    @click.stop
                />
                
                <!-- Document Preview in Lightbox -->
                <div
                    v-else-if="currentPreviewImage"
                    class="max-w-full max-h-full bg-white rounded-lg p-8 flex flex-col items-center justify-center"
                    @click.stop
                >
                    <FileText class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <p class="text-lg text-gray-600 mb-2">Document Preview</p>
                    <p class="text-sm text-gray-500 mb-4">{{ currentPreviewImage.image }}</p>
                    <a
                        :href="currentPreviewImage.image_url || getImageUrl(currentPreviewImage.image)"
                        target="_blank"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200"
                    >
                        <ExternalLink class="w-4 h-4 mr-2" />
                        Open Document
                    </a>
                </div>
                
                <!-- Lightbox Navigation -->
                <div v-if="overhead.images.length > 1" class="absolute inset-y-0 -left-12 flex items-center">
                    <button
                        @click.stop="previousImage"
                        :disabled="currentImageIndex === 0"
                        class="p-2 text-white hover:text-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <ChevronLeft class="w-8 h-8" />
                    </button>
                </div>
                
                <div v-if="overhead.images.length > 1" class="absolute inset-y-0 -right-12 flex items-center">
                    <button
                        @click.stop="nextImage"
                        :disabled="currentImageIndex === overhead.images.length - 1"
                        class="p-2 text-white hover:text-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <ChevronRight class="w-8 h-8" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Dialog v-model:open="showDeleteModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete Overhead</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ overhead.name }}"? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="showDeleteModal = false">Cancel</Button>
                    <Button variant="destructive" @click="deleteOverhead" :disabled="isDeleting">
                        <Loader2 v-if="isDeleting" class="w-4 h-4 mr-2 animate-spin" />
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppSidebarLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppSidebarLayout from '@/layouts/app/AppSidebarLayout.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { ArrowLeft, Edit, Trash2, Eye, FileText, Loader2, X, ChevronLeft, ChevronRight, ExternalLink } from 'lucide-vue-next';

interface OverheadImage {
    id: number;
    image: string;
    image_url: string;
}

interface Overhead {
    id: number;
    name: string;
    description?: string;
    date: string;
    amount: number;
    category: {
        id: number;
        name: string;
    };
    approver: {
        id: number;
        name: string;
    };
    images: OverheadImage[];
    can_be_edited_by: boolean;
    can_be_deleted_by: boolean;
    created_at: string;
    updated_at: string;
}

interface Props {
    overhead: Overhead;
}

const props = defineProps<Props>();

const showPreviewModal = ref(false);
const currentImageIndex = ref(0);
const showDeleteModal = ref(false);
const isDeleting = ref(false);

// Debug: Log the overhead data
console.log('Overhead data:', props.overhead);
console.log('Images data:', props.overhead.images);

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
        month: 'long',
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

const getImageUrl = (path: string): string => {
    if (!path) return '';
    
    // If path already contains full URL, return as is
    if (path.startsWith('http')) {
        return path;
    }
    
    // If path starts with storage/, remove it to avoid double storage
    if (path.startsWith('storage/')) {
        return `/${path}`;
    }
    
    // Otherwise, construct the storage URL
    return `/storage/${path}`;
};

const handleImageError = (event: Event) => {
    console.error('Image failed to load:', event);
    const img = event.target as HTMLImageElement;
    img.style.display = 'none';
};

const handleImageLoad = (event: Event) => {
    console.log('Image loaded successfully:', event);
};

const isImageFile = (path: string): boolean => {
    const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp'];
    return imageExtensions.some(ext => path.toLowerCase().endsWith(ext));
};

// Gallery functions
const currentPreviewImage = computed(() => {
    if (props.overhead.images && props.overhead.images.length > 0) {
        return props.overhead.images[currentImageIndex.value];
    }
    return null;
});

const openPreview = (imageIndex: number) => {
    currentImageIndex.value = imageIndex;
    showPreviewModal.value = true;
};

const closePreview = () => {
    showPreviewModal.value = false;
};

const setCurrentImage = (index: number) => {
    currentImageIndex.value = index;
};

const nextImage = () => {
    if (props.overhead.images && props.overhead.images.length > 0) {
        if (currentImageIndex.value < props.overhead.images.length - 1) {
            currentImageIndex.value++;
        }
    }
};

const previousImage = () => {
    if (props.overhead.images && props.overhead.images.length > 0) {
        if (currentImageIndex.value > 0) {
            currentImageIndex.value--;
        }
    }
};

const confirmDelete = () => {
    showDeleteModal.value = true;
};

const deleteOverhead = () => {
    isDeleting.value = true;
    router.delete(route('overheads.destroy', props.overhead.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

// Keyboard navigation
const handleKeydown = (event: KeyboardEvent) => {
    if (!showPreviewModal.value) return;
    
    switch (event.key) {
        case 'Escape':
            closePreview();
            break;
        case 'ArrowLeft':
            previousImage();
            break;
        case 'ArrowRight':
            nextImage();
            break;
    }
};

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
});
</script>

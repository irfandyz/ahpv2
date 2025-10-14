<template>
    <AppSidebarLayout>
        <div class="p-12">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Overhead</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Update overhead information</p>
            </div>
            <Link
                :href="route('overheads.show', overhead.id)"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg transition-colors duration-200"
            >
                <ArrowLeft class="w-4 h-4 mr-2" />
                Back to Overhead
            </Link>
        </div>

        <div class="max-w-4xl mx-auto">
            <form @submit.prevent="submitForm" class="space-y-8">
                <!-- Basic Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Basic Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Category -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Category <span class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="form.category_id"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.category_id }"
                            >
                                <option value="">Select Category</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">
                                    {{ category.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.category_id" class="mt-1 text-sm text-red-600">
                                {{ form.errors.category_id }}
                            </p>
                        </div>

                        <!-- Date -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Date <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.date"
                                type="date"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.date }"
                            />
                            <p v-if="form.errors.date" class="mt-1 text-sm text-red-600">
                                {{ form.errors.date }}
                            </p>
                        </div>

                        <!-- Amount -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Amount <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.amount"
                                type="number"
                                min="0"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.amount }"
                            />
                            <p v-if="form.errors.amount" class="mt-1 text-sm text-red-600">
                                {{ form.errors.amount }}
                            </p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                            :class="{ 'border-red-500': form.errors.description }"
                        ></textarea>
                        <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">
                            {{ form.errors.description }}
                        </p>
                    </div>
                </div>

                <!-- Current Attachments -->
                <div v-if="overhead.images && overhead.images.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Current Attachments</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div
                            v-for="(image, index) in overhead.images"
                            :key="image.id"
                            class="relative group border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden"
                        >
                            <!-- Image Preview -->
                            <div v-if="isImageFile(image.image)" class="aspect-video bg-gray-100 dark:bg-gray-700">
                                <img
                                    :src="getImageUrl(image.image)"
                                    :alt="`Attachment ${index + 1}`"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            
                            <!-- Document Preview -->
                            <div v-else class="aspect-video bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                                <div class="text-center">
                                    <FileText class="w-8 h-8 text-gray-400 mx-auto mb-2" />
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Document</p>
                                </div>
                            </div>
                            
                            <!-- Remove Button -->
                            <button
                                @click="removeExistingImage(image.id)"
                                class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity duration-200"
                            >
                                <X class="w-3 h-3" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- File Upload -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Add New Attachments</h2>
                    
                    <!-- Hidden File Input -->
                    <input
                        ref="fileInput"
                        @change="handleFileSelect"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"
                        multiple
                        class="hidden"
                    />
                    
                    <!-- Modern Upload Area -->
                    <div
                        @drop="handleDrop"
                        @dragover.prevent
                        @dragenter="handleDragEnter"
                        @dragleave="handleDragLeave"
                        @click="openFileDialog"
                        class="relative group cursor-pointer"
                    >
                        <!-- Upload Zone -->
                        <div
                            class="border-2 border-dashed rounded-xl p-8 text-center transition-all duration-200 ease-in-out"
                            :class="[
                                isDragOver 
                                    ? 'border-blue-500 bg-blue-50/50 dark:bg-blue-950/20' 
                                    : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600 hover:bg-gray-50/50 dark:hover:bg-gray-800/50'
                            ]"
                        >
                            <!-- Upload Icon -->
                            <div class="flex justify-center mb-4">
                                <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center group-hover:bg-blue-100 dark:group-hover:bg-blue-900/30 transition-colors duration-200">
                                    <Upload class="w-6 h-6 text-gray-400 group-hover:text-blue-500 transition-colors duration-200" />
                                </div>
                            </div>
                            
                            <!-- Upload Text -->
                            <div class="space-y-2">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    <span class="text-blue-600 dark:text-blue-400">Click to upload</span> or drag and drop
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    JPG, PNG, PDF, DOC, DOCX (max 5MB each)
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Selected Files Display -->
                    <div v-if="selectedFiles.length > 0" class="mt-6 space-y-4">
                        <h3 class="text-sm font-medium text-gray-900 dark:text-white">New Files</h3>
                        <div
                            v-for="(file, index) in selectedFiles"
                            :key="`file-${index}`"
                            class="relative bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-4 shadow-sm"
                        >
                            <div class="flex items-center space-x-3">
                                <!-- File Icon -->
                                <div class="flex-shrink-0">
                                    <div v-if="file.type === 'image'" class="w-10 h-10 rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-700">
                                        <img
                                            :src="file.preview"
                                            :alt="file.name"
                                            class="w-full h-full object-cover"
                                        />
                                    </div>
                                    <div v-else class="w-10 h-10 rounded-lg bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                                        <FileText class="w-5 h-5 text-red-600 dark:text-red-400" />
                                    </div>
                                </div>
                                
                                <!-- File Info -->
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                        {{ file.name }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ formatFileSize(file.size) }}
                                    </p>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex items-center space-x-2">
                                    <button
                                        v-if="file.type === 'pdf'"
                                        type="button"
                                        @click="openPreview(file.preview)"
                                        class="p-1.5 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                                        title="Preview"
                                    >
                                        <Eye class="w-4 h-4" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeFile(index)"
                                        class="p-1.5 text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                        title="Remove"
                                    >
                                        <X class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <p v-if="form.errors.images" class="mt-2 text-sm text-red-600">
                        {{ form.errors.images }}
                    </p>
                </div>

                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-4">
                    <Link
                        :href="route('overheads.show', overhead.id)"
                        class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg transition-colors duration-200"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white text-sm font-medium rounded-lg transition-colors duration-200 flex items-center"
                    >
                        <Loader2 v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                        Update Overhead
                    </button>
                </div>
            </form>
        </div>

        </div>

        <!-- Preview Modal -->
        <Dialog v-model:open="showPreviewModal">
            <DialogContent class="max-w-4xl">
                <DialogHeader>
                    <DialogTitle>File Preview</DialogTitle>
                </DialogHeader>
                <div class="mt-4">
                    <iframe
                        v-if="previewUrl"
                        :src="previewUrl"
                        class="w-full h-96 border rounded-lg"
                    ></iframe>
                </div>
            </DialogContent>
        </Dialog>
    </AppSidebarLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppSidebarLayout from '@/layouts/app/AppSidebarLayout.vue';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { ArrowLeft, Upload, FileText, Eye, X, Loader2 } from 'lucide-vue-next';

interface OverheadImage {
    id: number;
    image: string;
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
    images: OverheadImage[];
}

interface Category {
    id: number;
    name: string;
}

interface Props {
    overhead: Overhead;
    categories: Category[];
}

const props = defineProps<Props>();

const form = useForm({
    name: props.overhead.name,
    date: props.overhead.date,
    description: props.overhead.description || '',
    amount: props.overhead.amount,
    category_id: props.overhead.category.id,
    images: [] as File[],
    remove_images: [] as number[],
});

const fileInput = ref<HTMLInputElement>();
const selectedFiles = ref<Array<{
    file: File;
    name: string;
    size: number;
    type: string;
    preview: string;
}>>([]);
const isDragOver = ref(false);
const showPreviewModal = ref(false);
const previewUrl = ref('');

const handleFileSelect = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files) {
        addFiles(Array.from(target.files));
    }
};

const handleDrop = (event: DragEvent) => {
    event.preventDefault();
    isDragOver.value = false;
    
    if (event.dataTransfer?.files) {
        addFiles(Array.from(event.dataTransfer.files));
    }
};

const handleDragEnter = (event: DragEvent) => {
    event.preventDefault();
    isDragOver.value = true;
};

const handleDragLeave = (event: DragEvent) => {
    event.preventDefault();
    isDragOver.value = false;
};

const openFileDialog = () => {
    fileInput.value?.click();
};

const addFiles = (files: File[]) => {
    files.forEach(file => {
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!allowedTypes.includes(file.type)) {
            alert(`File type ${file.type} is not allowed.`);
            return;
        }

        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert(`File ${file.name} is too large. Maximum size is 5MB.`);
            return;
        }

        const fileData = {
            file,
            name: file.name,
            size: file.size,
            type: file.type.startsWith('image/') ? 'image' : 'document',
            preview: '',
        };

        // Create preview for images
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                fileData.preview = e.target?.result as string;
            };
            reader.readAsDataURL(file);
        }

        selectedFiles.value.push(fileData);
        form.images.push(file);
    });
};

const removeFile = (index: number) => {
    selectedFiles.value.splice(index, 1);
    form.images.splice(index, 1);
};

const removeExistingImage = (imageId: number) => {
    form.remove_images.push(imageId);
    // Remove from overhead.images array for UI update
    const index = props.overhead.images.findIndex(img => img.id === imageId);
    if (index > -1) {
        props.overhead.images.splice(index, 1);
    }
};

const openPreview = (url: string) => {
    previewUrl.value = url;
    showPreviewModal.value = true;
};

const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const getImageUrl = (path: string): string => {
    return `/storage/${path}`;
};

const isImageFile = (path: string): boolean => {
    const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp'];
    return imageExtensions.some(ext => path.toLowerCase().endsWith(ext));
};

const submitForm = () => {
    form.put(route('overheads.update', props.overhead.id), {
        forceFormData: true,
    });
};
</script>

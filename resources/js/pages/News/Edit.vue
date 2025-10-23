<script setup lang="ts">
import { ref, reactive } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import RichTextEditor from '@/components/RichTextEditor.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { 
    ArrowLeft, 
    Save, 
    Upload, 
    X, 
    Image as ImageIcon, 
    Video, 
    File, 
    Plus,
    AlertCircle,
    CheckCircle,
    Trash2,
    Eye,
    ChevronUp,
    ChevronDown
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'

interface NewsFile {
    id: number
    file: string
    original_name: string
    alt_text: string
    type: 'image' | 'video' | 'document'
    sort_order: number
    full_path: string
    formatted_file_size: string
}

interface News {
    id: number
    title: string
    content: string
    date: string
    author: string
    status: 'draft' | 'published'
    is_featured: boolean
    created_at: string
    updated_at: string
    files: NewsFile[]
    formatted_date: string
    excerpt: string
}

interface Props {
    news: News
}

const props = defineProps<Props>()

const formatDateForInput = (dateString: string) => {
    const date = new Date(dateString)
    return date.toISOString().split('T')[0]
}

const form = useForm({
    title: props.news.title,
    content: props.news.content,
    date: formatDateForInput(props.news.date),
    author: props.news.author || '',
    status: props.news.status,
    is_featured: props.news.is_featured,
    files: [] as any[]
})


const statusOptions = [
    { value: 'draft', label: 'Draft' },
    { value: 'published', label: 'Published' }
]

const fileTypes = [
    { value: 'image', label: 'Image', icon: ImageIcon },
    { value: 'video', label: 'Video', icon: Video },
    { value: 'document', label: 'Document', icon: File }
]

const showDeleteFileModal = ref(false)
const fileToDelete = ref<NewsFile | null>(null)

const addFile = () => {
    form.files.push({
        file: null,
        original_name: '',
        alt_text: '',
        type: 'image',
        sort_order: form.files.length
    })
}

const removeFile = (index: number) => {
    form.files.splice(index, 1)
    // Reorder sort_order
    form.files.forEach((file, idx) => {
        file.sort_order = idx
    })
}

const confirmDeleteFile = (file: NewsFile) => {
    fileToDelete.value = file
    showDeleteFileModal.value = true
}

const deleteFile = () => {
    if (fileToDelete.value) {
        // Remove from existing files
        const index = props.news.files.findIndex(f => f.id === fileToDelete.value!.id)
        if (index > -1) {
            props.news.files.splice(index, 1)
        }
        showDeleteFileModal.value = false
        fileToDelete.value = null
    }
}

const handleFileChange = (index: number, event: Event) => {
    const target = event.target as HTMLInputElement
    const file = target.files?.[0]
    
    if (file) {
        form.files[index].file = file
        form.files[index].original_name = file.name
        
        // Create preview for images
        if (form.files[index].type === 'image') {
            const reader = new FileReader()
            reader.onload = (e) => {
                form.files[index].preview = e.target?.result as string
            }
            reader.readAsDataURL(file)
        }
    }
}

const submitForm = () => {
    form
        .transform(() => {
            const formData = new FormData()

            // Spoof method PUT when using multipart/form-data
            formData.append('_method', 'PUT')

            // Basic fields
            formData.append('title', form.title)
            formData.append('content', form.content)
            formData.append('date', form.date)
            formData.append('author', form.author)
            formData.append('status', form.status)
            formData.append('is_featured', form.is_featured ? '1' : '0')

            // New files only
            form.files.forEach((fileData, index) => {
                if (fileData.file) {
                    formData.append(`files[${index}][file]`, fileData.file)
                    formData.append(`files[${index}][type]`, fileData.type)
                    formData.append(`files[${index}][alt_text]`, fileData.alt_text)
                    formData.append(`files[${index}][sort_order]`, String(fileData.sort_order))
                    formData.append(`files[${index}][original_name]`, fileData.original_name || '')
                }
            })


            return formData
        })
        .post(route('news.update', props.news.id), {
            forceFormData: true
        })
}

const getFileIcon = (type: string) => {
    const fileType = fileTypes.find(ft => ft.value === type)
    return fileType?.icon || File
}

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
}

</script>

<template>
    <AppLayout>
        <Head title="Edit Article" />
        
        <div class="space-y-6 p-5">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('news.index')" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 transition-colors">
                        <ArrowLeft class="h-4 w-4" />
                        Back to News & Articles
                    </Link>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Edit Article</h1>
                        <p class="text-gray-600 mt-1">Update your article</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Preview button removed -->
                </div>
            </div>

            <!-- Form -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Basic Information -->
                    <Card>
                        <CardHeader>
                            <CardTitle>Article Information</CardTitle>
                            <CardDescription>Update the information for your article</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div>
                                <Label for="title">Title *</Label>
                                <Input
                                    id="title"
                                    v-model="form.title"
                                    placeholder="Enter article title"
                                    class="mt-1"
                                    :class="{ 'border-red-500': form.errors.title }"
                                />
                                <p v-if="form.errors.title" class="text-red-500 text-sm mt-1">{{ form.errors.title }}</p>
                            </div>
                            
                            <div>
                                <Label for="content">Content *</Label>
                                <div class="mt-1">
                                    <RichTextEditor
                                        v-model="form.content"
                                        placeholder="Write your news content here..."
                                        :class="form.errors.content ? 'border-red-500' : ''"
                                    />
                                </div>
                                <p v-if="form.errors.content" class="text-red-500 text-sm mt-1">{{ form.errors.content }}</p>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <Label for="date">Date *</Label>
                                    <Input
                                        id="date"
                                        v-model="form.date"
                                        type="date"
                                        class="mt-1"
                                        :class="{ 'border-red-500': form.errors.date }"
                                    />
                                    <p v-if="form.errors.date" class="text-red-500 text-sm mt-1">{{ form.errors.date }}</p>
                                </div>
                                
                                <div>
                                    <Label for="author">Author</Label>
                                    <Input
                                        id="author"
                                        v-model="form.author"
                                        placeholder="Enter author name"
                                        class="mt-1"
                                        :class="{ 'border-red-500': form.errors.author }"
                                    />
                                    <p v-if="form.errors.author" class="text-red-500 text-sm mt-1">{{ form.errors.author }}</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Existing Files -->
                    <Card v-if="props.news.files.length > 0">
                        <CardHeader>
                            <CardTitle>Current Attachments</CardTitle>
                            <CardDescription>Manage existing files attached to this news</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div class="space-y-3">
                                <div
                                    v-for="file in props.news.files"
                                    :key="file.id"
                                    class="flex items-center justify-between p-3 border border-gray-200 rounded-lg"
                                >
                                    <div class="flex items-center gap-3">
                                        <component :is="getFileIcon(file.type)" class="h-8 w-8 text-gray-500" />
                                        <div>
                                            <p class="font-medium text-gray-900">{{ file.original_name }}</p>
                                            <p class="text-sm text-gray-500">{{ file.formatted_file_size }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <Badge variant="secondary" class="text-xs">
                                            {{ fileTypes.find(ft => ft.value === file.type)?.label }}
                                        </Badge>
                                        <Button @click="confirmDeleteFile(file)" variant="outline" size="sm" class="text-red-600 hover:text-red-700">
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- New File Attachments -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <div>
                                    <CardTitle>Add New Attachments</CardTitle>
                                    <CardDescription>Upload additional files to your news</CardDescription>
                                </div>
                                <Button @click="addFile" variant="outline" size="sm" class="flex items-center gap-2">
                                    <Plus class="h-4 w-4" />
                                    Add File
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div v-if="form.files.length === 0" class="text-center py-8 text-gray-500">
                                <Upload class="h-12 w-12 mx-auto mb-4 text-gray-300" />
                                <p>No new files to add</p>
                                <p class="text-sm">Click "Add File" to upload new attachments</p>
                            </div>
                            
                            <div v-else class="space-y-4">
                                <div
                                    v-for="(file, index) in form.files"
                                    :key="index"
                                    class="border border-gray-200 rounded-lg p-4 space-y-3"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <component :is="getFileIcon(file.type)" class="h-8 w-8 text-gray-500" />
                                            <div>
                                                <p class="font-medium text-gray-900">{{ file.original_name || 'No file selected' }}</p>
                                                <p class="text-sm text-gray-500">{{ fileTypes.find(ft => ft.value === file.type)?.label }}</p>
                                            </div>
                                        </div>
                                        <Button @click="removeFile(index)" variant="outline" size="sm" class="text-red-600 hover:text-red-700">
                                            <X class="h-4 w-4" />
                                        </Button>
                                    </div>
                                    
                                    <!-- File Preview -->
                                    <div v-if="file.preview" class="mt-3">
                                        <img :src="file.preview" alt="Preview" class="w-full h-32 object-cover rounded-lg" />
                                    </div>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div>
                                            <Label :for="`file-${index}`">File</Label>
                                            <Input
                                                :id="`file-${index}`"
                                                type="file"
                                                @change="handleFileChange(index, $event)"
                                                class="mt-1"
                                            />
                                        </div>
                                        
                                        <div>
                                            <Label :for="`type-${index}`">Type</Label>
                                            <select
                                                :id="`type-${index}`"
                                                v-model="file.type"
                                                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md bg-white text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            >
                                                <option v-for="type in fileTypes" :key="type.value" :value="type.value">
                                                    {{ type.label }}
                                                </option>
                                            </select>
                                        </div>
                                        
                                        <div>
                                            <Label :for="`alt-${index}`">Alt Text</Label>
                                            <Input
                                                :id="`alt-${index}`"
                                                v-model="file.alt_text"
                                                placeholder="Describe the file for accessibility"
                                                class="mt-1"
                                            />
                                        </div>
                                        
                                        <div>
                                            <Label :for="`order-${index}`">Sort Order</Label>
                                            <Input
                                                :id="`order-${index}`"
                                                v-model.number="file.sort_order"
                                                type="number"
                                                min="0"
                                                class="mt-1"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Publishing Options -->
                    <Card>
                        <CardHeader>
                            <CardTitle>Publishing</CardTitle>
                            <CardDescription>Control when and how your news is published</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div>
                                <Label for="status">Status</Label>
                                <select
                                    id="status"
                                    v-model="form.status"
                                    class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md bg-white text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <input
                                    id="featured"
                                    v-model="form.is_featured"
                                    type="checkbox"
                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <Label for="featured" class="text-sm font-medium">Featured News</Label>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- News Info -->
                    <Card>
                        <CardHeader>
                            <CardTitle>News Details</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Created:</span>
                                <span>{{ formatDate(props.news.created_at) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Updated:</span>
                                <span>{{ formatDate(props.news.updated_at) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Files:</span>
                                <span>{{ props.news.files.length }} attached</span>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Actions -->
                    <Card>
                        <CardHeader>
                            <CardTitle>Actions</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <Button @click="submitForm" :disabled="form.processing" class="w-full">
                                <Save v-if="!form.processing" class="h-4 w-4 mr-2" />
                                <div v-else class="h-4 w-4 mr-2 border-2 border-white border-t-transparent rounded-full animate-spin" />
                                {{ form.processing ? 'Updating...' : 'Update News' }}
                            </Button>
                            
                            <Link :href="route('news.index')" class="block">
                                <Button variant="outline" class="w-full">
                                    Cancel
                                </Button>
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Error Messages -->
            <div v-if="Object.keys(form.errors).length > 0" class="space-y-2">
                <Alert v-for="(error, field) in form.errors" :key="field" variant="destructive">
                    <AlertCircle class="h-4 w-4" />
                    <AlertDescription>{{ error }}</AlertDescription>
                </Alert>
            </div>
        </div>

        <!-- Delete File Confirmation Modal -->
        <Dialog :open="showDeleteFileModal" @update:open="showDeleteFileModal = false">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete File</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ fileToDelete?.original_name }}"? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button @click="showDeleteFileModal = false" variant="outline">
                        Cancel
                    </Button>
                    <Button @click="deleteFile" variant="destructive">
                        <Trash2 class="h-4 w-4 mr-2" />
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

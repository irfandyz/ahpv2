<script setup lang="ts">
import { ref, reactive, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import RichTextEditor from '@/components/RichTextEditor.vue'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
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
    ChevronUp,
    ChevronDown
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'

interface NewsFile {
    id?: number
    file: File | null
    original_name: string
    alt_text: string
    type: 'image' | 'video' | 'document'
    sort_order: number
    preview?: string
}

const form = reactive({
    title: '',
    content: '',
    date: new Date().toISOString().split('T')[0],
    author: '',
    status: 'draft' as 'draft' | 'published',
    is_featured: false,
    processing: false,
    errors: {} as Record<string, string>
})


const files = ref<NewsFile[]>([])

const statusOptions = [
    { value: 'draft', label: 'Draft' },
    { value: 'published', label: 'Published' }
]

const fileTypes = [
    { value: 'image', label: 'Image', icon: ImageIcon },
    { value: 'video', label: 'Video', icon: Video },
    { value: 'document', label: 'Document', icon: File }
]

const addFile = () => {
    files.value.push({
        file: null,
        original_name: '',
        alt_text: '',
        type: 'image',
        sort_order: files.value.length
    })
}

const removeFile = (index: number) => {
    files.value.splice(index, 1)
    // Reorder sort_order
    reorderFiles()
}

const reorderFiles = () => {
    files.value.forEach((file, idx) => {
        file.sort_order = idx
    })
}

const moveFileUp = (index: number) => {
    if (index > 0) {
        const temp = files.value[index]
        files.value[index] = files.value[index - 1]
        files.value[index - 1] = temp
        reorderFiles()
    }
}

const moveFileDown = (index: number) => {
    if (index < files.value.length - 1) {
        const temp = files.value[index]
        files.value[index] = files.value[index + 1]
        files.value[index + 1] = temp
        reorderFiles()
    }
}

const handleFileChange = (index: number, event: Event) => {
    const target = event.target as HTMLInputElement
    const file = target.files?.[0]
    
    if (file) {
        files.value[index].file = file
        files.value[index].original_name = file.name
        
        // Auto detect file type based on MIME type
        const mimeType = file.type
        if (mimeType.startsWith('image/')) {
            files.value[index].type = 'image'
        } else if (mimeType.startsWith('video/')) {
            files.value[index].type = 'video'
        } else {
            files.value[index].type = 'document'
        }
        
        // Create preview for images
        if (files.value[index].type === 'image') {
            const reader = new FileReader()
            reader.onload = (e) => {
                files.value[index].preview = e.target?.result as string
            }
            reader.readAsDataURL(file)
        }
    }
}

const submitForm = () => {
    
    // Validate required fields
    if (!form.title.trim()) {
        alert('Title is required')
        return
    }
    
    if (!form.content.trim()) {
        alert('Content is required')
        return
    }
    
    if (!form.date) {
        alert('Date is required')
        return
    }
    
    // Set processing state
    form.processing = true
    form.errors = {}
    
    // Prepare form data for file upload
    const formData = new FormData()
    
    // Add basic fields
    formData.append('title', form.title.trim())
    formData.append('content', form.content.trim())
    formData.append('date', form.date)
    formData.append('author', form.author.trim())
    formData.append('status', form.status)
    formData.append('is_featured', form.is_featured ? '1' : '0')
    
    // Add files
    files.value.forEach((fileData, index) => {
        if (fileData.file) {
            formData.append(`files[${index}][file]`, fileData.file)
            formData.append(`files[${index}][type]`, fileData.type)
            formData.append(`files[${index}][alt_text]`, fileData.alt_text)
            formData.append(`files[${index}][sort_order]`, fileData.sort_order.toString())
            formData.append(`files[${index}][original_name]`, fileData.original_name)
        }
    })
    
    
    router.post(route('news.store'), formData, {
        forceFormData: true,
        onStart: () => {
            form.processing = true
        },
        onSuccess: () => {
            form.processing = false
        },
        onError: (errors) => {
            form.processing = false
            form.errors = errors
        },
        onFinish: () => {
            form.processing = false
        }
    })
}

const getFileIcon = (type: string) => {
    const fileType = fileTypes.find(ft => ft.value === type)
    return fileType?.icon || File
}


</script>

<template>
    <AppLayout>
        <Head title="Create Article" />
        
        <div class="space-y-6 p-5">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('news.index')" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 transition-colors">
                        <ArrowLeft class="h-4 w-4" />
                        Back to News & Articles
                    </Link>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Create Article</h1>
                        <p class="text-gray-600 mt-1">Add a new article to your content</p>
                    </div>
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
                            <CardDescription>Enter the basic information for your article</CardDescription>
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
                                    @keydown.enter.prevent
                                />
                                <p v-if="form.errors.title" class="text-red-500 text-sm mt-1">{{ form.errors.title }}</p>
                            </div>
                            
                            <div>
                                <Label for="content">Content *</Label>
                                <div class="mt-1">
                                    <RichTextEditor
                                        v-model="form.content"
                                        placeholder="Write your article content here..."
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
                                        @keydown.enter.prevent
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
                                        @keydown.enter.prevent
                                    />
                                    <p v-if="form.errors.author" class="text-red-500 text-sm mt-1">{{ form.errors.author }}</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- File Attachments -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <div>
                            <CardTitle>Attachments</CardTitle>
                            <CardDescription>Add images, videos, or documents to your article</CardDescription>
                                </div>
                                <Button @click="addFile" variant="outline" size="sm" class="flex items-center gap-2">
                                    <Plus class="h-4 w-4" />
                                    Add File
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div v-if="files.length === 0" class="text-center py-8 text-gray-500">
                                <Upload class="h-12 w-12 mx-auto mb-4 text-gray-300" />
                                <p>No files attached yet</p>
                                <p class="text-sm">Click "Add File" to upload attachments</p>
                            </div>
                            
                            <div v-else class="space-y-4">
                                <div
                                    v-for="(file, index) in files"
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
                                        <div class="flex items-center gap-2">
                                            <!-- Sort Order Controls -->
                                            <div class="flex flex-col gap-1">
                                                <Button 
                                                    @click="moveFileUp(index)" 
                                                    variant="outline" 
                                                    size="sm" 
                                                    :disabled="index === 0"
                                                    class="h-6 w-6 p-0"
                                                >
                                                    <ChevronUp class="h-3 w-3" />
                                                </Button>
                                                <Button 
                                                    @click="moveFileDown(index)" 
                                                    variant="outline" 
                                                    size="sm" 
                                                    :disabled="index === files.length - 1"
                                                    class="h-6 w-6 p-0"
                                                >
                                                    <ChevronDown class="h-3 w-3" />
                                                </Button>
                                            </div>
                                            <Button @click="removeFile(index)" variant="outline" size="sm" class="text-red-600 hover:text-red-700">
                                                <X class="h-4 w-4" />
                                            </Button>
                                        </div>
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
                                            <Label :for="`type-${index}`">Type (Auto-detected)</Label>
                                            <div class="mt-1 flex items-center gap-2">
                                                <div class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm bg-gray-50">
                                                    <div class="flex items-center gap-2">
                                                        <component :is="getFileIcon(file.type)" class="h-4 w-4" />
                                                        {{ fileTypes.find(ft => ft.value === file.type)?.label }}
                                                    </div>
                                                </div>
                                                <Button 
                                                    type="button" 
                                                    variant="outline" 
                                                    size="sm" 
                                                    @click="file.type = file.type === 'image' ? 'video' : file.type === 'video' ? 'document' : 'image'"
                                                    class="text-xs"
                                                >
                                                    Change
                                                </Button>
                                            </div>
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
                                            <Label :for="`order-${index}`">Sort Order (Auto-generated)</Label>
                                            <div class="mt-1 flex items-center gap-2">
                                                <div class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm bg-gray-50 text-center">
                                                    {{ file.sort_order }}
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    Position {{ index + 1 }} of {{ files.length }}
                                                </div>
                                            </div>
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
                                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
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

                    <!-- Actions -->
                    <Card>
                        <CardHeader>
                            <CardTitle>Actions</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <Button type="button" @click="submitForm" :disabled="form.processing" class="w-full">
                                <Save v-if="!form.processing" class="h-4 w-4 mr-2" />
                                <div v-else class="h-4 w-4 mr-2 border-2 border-white border-t-transparent rounded-full animate-spin" />
                                {{ form.processing ? 'Creating...' : 'Create Article' }}
                            </Button>
                            
                            <Link :href="route('news.index')" class="block">
                                <Button variant="outline" class="w-full">
                                    Cancel
                                </Button>
                            </Link>
                        </CardContent>
                    </Card>

                    <!-- Help -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2">
                                <AlertCircle class="h-5 w-5 text-blue-500" />
                                Tips
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm text-gray-600">
                            <div class="flex items-start gap-2">
                                <CheckCircle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                <p>Use descriptive titles to help readers find your content</p>
                            </div>
                            <div class="flex items-start gap-2">
                                <CheckCircle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                <p>Add alt text to images for better accessibility</p>
                            </div>
                            <div class="flex items-start gap-2">
                                <CheckCircle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                <p>Use sort order to control file display sequence</p>
                            </div>
                            <div class="flex items-start gap-2">
                                <CheckCircle class="h-4 w-4 text-green-500 mt-0.5 flex-shrink-0" />
                                <p>Save as draft to review before publishing</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Error Messages -->
            <div v-if="Object.keys(form.errors).length > 0" class="space-y-2">
                <div v-for="(error, field) in form.errors" :key="field" class="bg-red-50 border border-red-200 rounded-md p-3">
                    <div class="flex items-center gap-2">
                        <AlertCircle class="h-4 w-4 text-red-500" />
                        <span class="text-red-700 text-sm">{{ error }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

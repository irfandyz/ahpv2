<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { 
    ArrowLeft, 
    Edit, 
    Trash2, 
    Star, 
    StarOff, 
    Eye, 
    EyeOff,
    Calendar,
    User,
    FileText,
    Image as ImageIcon,
    Video,
    File,
    Download,
    ExternalLink
} from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import { useRole } from '@/composables/useRole'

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
const { canManageContent } = useRole()

const showDeleteModal = ref(false)
const isDeleting = ref(false)

const confirmDelete = () => {
    showDeleteModal.value = true
}

const deleteNews = () => {
    isDeleting.value = true
    router.delete(route('news.destroy', props.news.id), {
        onSuccess: () => {
            showDeleteModal.value = false
            isDeleting.value = false
        },
        onError: () => {
            isDeleting.value = false
        }
    })
}

const toggleFeatured = () => {
    router.patch(route('news.toggle-featured', props.news.id), {}, {
        preserveState: true
    })
}

const toggleStatus = () => {
    router.patch(route('news.toggle-status', props.news.id), {}, {
        preserveState: true
    })
}

const getFileIcon = (type: string) => {
    switch (type) {
        case 'image': return ImageIcon
        case 'video': return Video
        case 'document': return File
        default: return FileText
    }
}

const getStatusColor = (status: string) => {
    switch (status) {
        case 'published': return 'bg-green-100 text-green-800'
        case 'draft': return 'bg-yellow-100 text-yellow-800'
        default: return 'bg-gray-100 text-gray-800'
    }
}

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
}

const downloadFile = (file: NewsFile) => {
    try {
        // Use the download route for proper file download
        const downloadUrl = route('news-files.download', file.id)
        
        // Create a temporary link element
        const link = document.createElement('a')
        link.href = downloadUrl
        link.download = file.original_name || 'download'
        link.target = '_blank'
        
        // Add to DOM temporarily
        document.body.appendChild(link)
        
        // Trigger download
        link.click()
        
        // Clean up
        document.body.removeChild(link)
    } catch (error) {
        console.error('Download failed:', error)
        // Fallback: open in new tab
        window.open(file.full_path, '_blank')
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="`${props.news.title} · News & Articles`" />
        
        <div class="space-y-6 p-5">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('news.index')" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 transition-colors">
                        <ArrowLeft class="h-4 w-4" />
                        Back to News & Articles
                    </Link>
                </div>
                <div class="flex items-center gap-3">
                    <Button v-if="canManageContent()" @click="toggleFeatured" :variant="props.news.is_featured ? 'default' : 'outline'" size="sm">
                        <Star v-if="props.news.is_featured" class="h-4 w-4 mr-2" />
                        <StarOff v-else class="h-4 w-4 mr-2" />
                        {{ props.news.is_featured ? 'Featured' : 'Mark Featured' }}
                    </Button>
                    <Button v-if="canManageContent()" @click="toggleStatus" :variant="props.news.status === 'published' ? 'default' : 'outline'" size="sm">
                        <Eye v-if="props.news.status === 'published'" class="h-4 w-4 mr-2" />
                        <EyeOff v-else class="h-4 w-4 mr-2" />
                        {{ props.news.status === 'published' ? 'Published' : 'Draft' }}
                    </Button>
                    <Link v-if="canManageContent()" :href="route('news.edit', props.news.id)" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 transition-colors">
                        <Edit class="h-4 w-4" />
                        Edit
                    </Link>
                </div>
            </div>

            <!-- News Content -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- News Header -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <CardTitle class="text-3xl font-bold text-gray-900 mb-4">
                                        {{ props.news.title }}
                                    </CardTitle>
                                    <div class="flex items-center gap-4 text-sm text-gray-500 mb-4">
                                        <div class="flex items-center gap-1">
                                            <Calendar class="h-4 w-4" />
                                            {{ formatDate(props.news.date) }}
                                        </div>
                                        <div v-if="props.news.author" class="flex items-center gap-1">
                                            <User class="h-4 w-4" />
                                            {{ props.news.author }}
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <Badge :class="getStatusColor(props.news.status)" class="text-sm">
                                            {{ props.news.status }}
                                        </Badge>
                                        <Badge v-if="props.news.is_featured" variant="secondary" class="text-sm bg-yellow-100 text-yellow-800">
                                            Featured
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="prose prose-lg max-w-none prose-headings:text-gray-900 prose-headings:font-semibold prose-p:text-gray-700 prose-p:leading-relaxed prose-a:text-blue-600 prose-a:no-underline hover:prose-a:underline prose-strong:text-gray-900 prose-strong:font-semibold prose-em:text-gray-600 prose-ul:text-gray-700 prose-ol:text-gray-700 prose-li:text-gray-700 prose-blockquote:border-l-4 prose-blockquote:border-blue-500 prose-blockquote:bg-blue-50 prose-blockquote:pl-4 prose-blockquote:py-2 prose-blockquote:italic prose-code:bg-gray-100 prose-code:px-1 prose-code:py-0.5 prose-code:rounded prose-code:text-sm prose-code:font-mono">
                                <div v-html="props.news.content"></div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Files Section -->
                    <Card v-if="props.news.files && props.news.files.length > 0">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2">
                                <FileText class="h-5 w-5" />
                                Attachments
                                <Badge variant="secondary" class="text-xs">
                                    {{ props.news.files.length }} file{{ props.news.files.length > 1 ? 's' : '' }}
                                </Badge>
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div
                                    v-for="file in props.news.files"
                                    :key="file.id"
                                    class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
                                >
                                    <div class="flex items-start gap-3">
                                        <component :is="getFileIcon(file.type)" class="h-8 w-8 text-gray-500 mt-1" />
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-medium text-gray-900 truncate">{{ file.original_name }}</h4>
                                            <p class="text-sm text-gray-500">{{ file.formatted_file_size }}</p>
                                            <p v-if="file.alt_text" class="text-sm text-gray-600 mt-1">{{ file.alt_text }}</p>
                                        </div>
                                        <Button @click="downloadFile(file)" variant="outline" size="sm" class="flex-shrink-0">
                                            <Download class="h-4 w-4 mr-1" />
                                            Download
                                        </Button>
                                    </div>
                                    
                                    <!-- Image Preview -->
                                    <div v-if="file.type === 'image'" class="mt-3">
                                        <img 
                                            :src="file.full_path" 
                                            :alt="file.alt_text || file.original_name"
                                            class="w-full h-48 object-cover rounded-lg"
                                            @error="console.error('Image load error:', file.full_path)"
                                        />
                                    </div>
                                    
                                    <!-- Video Preview -->
                                    <div v-else-if="file.type === 'video'" class="mt-3">
                                        <video 
                                            :src="file.full_path" 
                                            controls
                                            class="w-full h-48 rounded-lg"
                                        >
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- News Info -->
                    <Card>
                        <CardHeader>
                    <CardTitle>Article Details</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-3 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Status:</span>
                                    <Badge :class="getStatusColor(props.news.status)" class="text-xs">
                                        {{ props.news.status }}
                                    </Badge>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Featured:</span>
                                    <span class="font-medium">{{ props.news.is_featured ? 'Yes' : 'No' }}</span>
                                </div>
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
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Quick Actions -->
                    <Card>
                        <CardHeader>
                            <CardTitle>Quick Actions</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <Link v-if="canManageContent()" :href="route('news.edit', props.news.id)" class="block">
                                <Button variant="outline" class="w-full justify-start">
                                    <Edit class="h-4 w-4 mr-2" />
                                Edit Article
                                </Button>
                            </Link>
                            
                            <Button v-if="canManageContent()" @click="toggleFeatured" :variant="props.news.is_featured ? 'default' : 'outline'" class="w-full justify-start">
                                <Star v-if="props.news.is_featured" class="h-4 w-4 mr-2" />
                                <StarOff v-else class="h-4 w-4 mr-2" />
                                {{ props.news.is_featured ? 'Remove Featured' : 'Mark Featured' }}
                            </Button>
                            
                            <Button v-if="canManageContent()" @click="toggleStatus" :variant="props.news.status === 'published' ? 'default' : 'outline'" class="w-full justify-start">
                                <Eye v-if="props.news.status === 'published'" class="h-4 w-4 mr-2" />
                                <EyeOff v-else class="h-4 w-4 mr-2" />
                                {{ props.news.status === 'published' ? 'Unpublish' : 'Publish' }}
                            </Button>
                            
                            <Button v-if="canManageContent()" @click="confirmDelete" variant="destructive" class="w-full justify-start">
                                <Trash2 class="h-4 w-4 mr-2" />
                                Delete News
                            </Button>
                        </CardContent>
                    </Card>

                    <!-- File Summary -->
                    <Card v-if="props.news.files.length > 0">
                        <CardHeader>
                            <CardTitle>File Summary</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Images:</span>
                                    <span>{{ props.news.files.filter(f => f.type === 'image').length }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Videos:</span>
                                    <span>{{ props.news.files.filter(f => f.type === 'video').length }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Documents:</span>
                                    <span>{{ props.news.files.filter(f => f.type === 'document').length }}</span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Dialog :open="showDeleteModal" @update:open="showDeleteModal = false">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete News</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ props.news.title }}"? This action cannot be undone and will also delete all associated files.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button @click="showDeleteModal = false" variant="outline" :disabled="isDeleting">
                        Cancel
                    </Button>
                    <Button @click="deleteNews" variant="destructive" :disabled="isDeleting">
                        <Trash2 v-if="!isDeleting" class="h-4 w-4 mr-2" />
                        <div v-else class="h-4 w-4 mr-2 border-2 border-white border-t-transparent rounded-full animate-spin" />
                        {{ isDeleting ? 'Deleting...' : 'Delete' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

<style scoped>
.prose {
    color: #374151;
    line-height: 1.75;
}

.prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
    color: #111827;
    font-weight: 600;
    margin-top: 1.5em;
    margin-bottom: 0.5em;
}

.prose p {
    margin-bottom: 1em;
}

.prose ul, .prose ol {
    margin-bottom: 1em;
    padding-left: 1.5em;
}

.prose li {
    margin-bottom: 0.25em;
}

.prose blockquote {
    border-left: 4px solid #e5e7eb;
    padding-left: 1em;
    margin: 1em 0;
    font-style: italic;
    color: #6b7280;
}

.prose code {
    background-color: #f3f4f6;
    padding: 0.125em 0.25em;
    border-radius: 0.25em;
    font-size: 0.875em;
}

.prose pre {
    background-color: #f3f4f6;
    padding: 1em;
    border-radius: 0.5em;
    overflow-x: auto;
    margin: 1em 0;
}

.prose img {
    max-width: 100%;
    height: auto;
    border-radius: 0.5em;
    margin: 1em 0;
}

/* Rich Text Editor Styling */
.prose h1 {
    font-size: 2rem;
    font-weight: 700;
    line-height: 1.2;
    margin-top: 1.5rem;
    margin-bottom: 0.5rem;
    color: #111827;
}

.prose h2 {
    font-size: 1.5rem;
    font-weight: 600;
    line-height: 1.3;
    margin-top: 1.25rem;
    margin-bottom: 0.5rem;
    color: #111827;
}

.prose h3 {
    font-size: 1.25rem;
    font-weight: 600;
    line-height: 1.4;
    margin-top: 1rem;
    margin-bottom: 0.5rem;
    color: #111827;
}

.prose p {
    margin-bottom: 1rem;
    line-height: 1.7;
    color: #374151;
}

.prose ul, .prose ol {
    margin-bottom: 1rem;
    padding-left: 1.5rem;
    color: #374151;
}

.prose li {
    margin-bottom: 0.25rem;
    line-height: 1.6;
}

.prose blockquote {
    border-left: 4px solid #3b82f6;
    padding-left: 1rem;
    margin: 1rem 0;
    font-style: italic;
    color: #6b7280;
    background-color: #eff6ff;
    padding: 0.75rem 1rem;
    border-radius: 0.375rem;
}

.prose code {
    background-color: #f3f4f6;
    padding: 0.125rem 0.25rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    font-family: ui-monospace, SFMono-Regular, "SF Mono", Consolas, "Liberation Mono", Menlo, monospace;
    color: #374151;
}

.prose a {
    color: #2563eb;
    text-decoration: underline;
    font-weight: 500;
}

.prose a:hover {
    color: #1d4ed8;
}

.prose strong {
    font-weight: 700;
    color: #111827;
}

.prose em {
    font-style: italic;
    color: #6b7280;
}

.prose u {
    text-decoration: underline;
}

.prose s {
    text-decoration: line-through;
}

.prose table {
    width: 100%;
    border-collapse: collapse;
    margin: 1rem 0;
}

.prose th, .prose td {
    border: 1px solid #e5e7eb;
    padding: 0.75rem;
    text-align: left;
}

.prose th {
    background-color: #f9fafb;
    font-weight: 600;
    color: #111827;
}

.prose td {
    color: #374151;
}
</style>

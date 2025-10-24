<template>
  <Head :title="news.title" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <!-- Modern Header with Gradient Background -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
      <div class="absolute inset-0 bg-black/20"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center">
          <div class="flex items-center justify-center mb-6">
            <div class="p-4 bg-white/10 backdrop-blur-sm rounded-2xl">
              <Newspaper class="h-12 w-12 text-white" />
            </div>
          </div>
          <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
            {{ news.title }}
          </h1>
          <p class="text-xl text-white/80 mb-8">
            {{ news.formatted_date }}
          </p>
          <div class="flex items-center justify-center gap-4 text-white/70">
            <div v-if="news.author" class="flex items-center gap-2">
              <User class="h-5 w-5" />
              {{ news.author }}
            </div>
            <div class="flex items-center gap-2">
              <Calendar class="h-5 w-5" />
              {{ formatDate(news.date) }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
      <!-- Action Buttons -->
      <div class="mb-8 flex flex-col sm:flex-row gap-4 justify-end">
        <Button
          v-if="canManageContent()"
          @click="toggleFeatured"
          :variant="news.is_featured ? 'default' : 'outline'"
          class="px-6 py-3 rounded-xl transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1"
          :class="news.is_featured ? 'bg-gradient-to-r from-yellow-500 to-orange-500 hover:from-yellow-600 hover:to-orange-600 text-white' : 'border-yellow-300 text-yellow-600 hover:bg-yellow-50'"
        >
          <Star v-if="news.is_featured" class="w-5 h-5 mr-2" />
          <StarOff v-else class="w-5 h-5 mr-2" />
          {{ news.is_featured ? 'Featured' : 'Mark as Featured' }}
        </Button>

        <Button
          v-if="canManageContent()"
          @click="toggleStatus"
          :variant="news.status === 'published' ? 'default' : 'outline'"
          class="px-6 py-3 rounded-xl transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1"
          :class="news.status === 'published' ? 'bg-gradient-to-r from-green-500 to-emerald-500 hover:from-green-600 hover:to-emerald-600 text-white' : 'border-green-300 text-green-600 hover:bg-green-50'"
        >
          <Eye v-if="news.status === 'published'" class="w-5 h-5 mr-2" />
          <EyeOff v-else class="w-5 h-5 mr-2" />
          {{ news.status === 'published' ? 'Published' : 'Publish' }}
        </Button>

        <Link
          v-if="canManageContent()"
          :href="route('news.edit', news.id)"
          class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1 font-semibold"
        >
          <Edit class="w-5 h-5 mr-2" />
          Edit Article
        </Link>

        <Link
          :href="route('news.index')"
          class="inline-flex items-center px-6 py-3 bg-white/80 backdrop-blur-sm text-gray-700 border border-gray-200 rounded-xl hover:bg-white hover:border-gray-300 transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1 font-semibold"
        >
          <ArrowLeft class="w-5 h-5 mr-2" />
          Back to News
        </Link>
      </div>

      <!-- Article Content -->
      <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-blue-100 rounded-lg">
              <FileText class="h-5 w-5 text-blue-600" />
            </div>
            <span>Article Content</span>
          </CardTitle>
        </CardHeader>
        <CardContent class="p-8">
          <div class="prose prose-lg max-w-none">
            <div v-html="news.content" class="text-gray-700 leading-relaxed"></div>
          </div>
        </CardContent>
      </Card>

      <!-- Media Files -->
      <Card v-if="news.files && news.files.length > 0" class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-emerald-100 rounded-lg">
              <ImageIcon class="h-5 w-5 text-emerald-600" />
            </div>
            <span>Media Files</span>
          </CardTitle>
          <CardDescription class="text-gray-600 mt-2">
            {{ news.files.length }} file{{ news.files.length > 1 ? 's' : '' }} • Click to view or download
          </CardDescription>
        </CardHeader>
        <CardContent class="p-8">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
              v-for="file in news.files"
              :key="file.id"
              class="group cursor-pointer"
              @click="openFilePreview(file)"
            >
              <div class="relative aspect-video bg-gradient-to-br from-gray-100 to-gray-200 rounded-xl overflow-hidden border-2 border-gray-200 hover:border-blue-300 transition-all duration-300 hover:scale-105 hover:shadow-lg">
                <!-- Image Preview -->
                <img
                  v-if="file.type === 'image'"
                  :src="file.full_path"
                  :alt="file.alt_text || news.title"
                  class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                />
                
                <!-- Video Preview -->
                <video
                  v-else-if="file.type === 'video'"
                  :src="file.full_path"
                  class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                  preload="metadata"
                />
                
                <!-- Document Preview -->
                <div v-else class="w-full h-full flex items-center justify-center">
                  <div class="text-center">
                    <File class="w-12 h-12 text-gray-400 mx-auto mb-2" />
                    <p class="text-sm font-medium text-gray-500">{{ file.original_name }}</p>
                  </div>
                </div>

                <!-- File Type Badge -->
                <div class="absolute top-3 right-3">
                  <div class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-white/90 backdrop-blur-sm shadow ring-1 ring-black/5">
                    <component :is="getFileIcon(file.type)" class="w-3 h-3 mr-1" />
                    {{ file.type }}
                  </div>
                </div>

                <!-- File Size -->
                <div class="absolute bottom-3 left-3">
                  <div class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-white/90 backdrop-blur-sm shadow ring-1 ring-black/5">
                    {{ file.formatted_file_size }}
                  </div>
                </div>

                <!-- Hover Overlay -->
                <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                  <div class="text-center text-white">
                    <Eye class="w-8 h-8 mx-auto mb-2" />
                    <p class="text-sm font-medium">Click to view</p>
                  </div>
                </div>
              </div>

              <!-- File Info -->
              <div class="mt-3">
                <h4 class="font-medium text-gray-900 text-sm line-clamp-2">{{ file.original_name }}</h4>
                <p v-if="file.alt_text" class="text-xs text-gray-500 mt-1 line-clamp-2">{{ file.alt_text }}</p>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- No Media State -->
      <Card v-else class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
        <CardContent class="p-16 text-center">
          <div class="w-24 h-24 mx-auto mb-6 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
            <ImageIcon class="w-12 h-12 text-gray-400" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No Media Files</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            This article doesn't have any media files attached.
          </p>
          <Link
            v-if="canManageContent()"
            :href="route('news.edit', news.id)"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Add Media Files
          </Link>
        </CardContent>
      </Card>

      <!-- Article Stats -->
      <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
        <CardHeader class="bg-gradient-to-r from-slate-50 to-blue-50 border-b border-gray-200/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-slate-100 rounded-lg">
              <Calendar class="h-5 w-5 text-gray-600" />
            </div>
            <span>Article Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent class="p-8">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="text-center p-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <Calendar class="h-4 w-4 text-blue-600" />
              </div>
              <div class="text-lg font-bold text-blue-700">{{ formatDate(news.date) }}</div>
              <div class="text-xs text-blue-600">Published Date</div>
            </div>

            <div class="text-center p-4 bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <User class="h-4 w-4 text-green-600" />
              </div>
              <div class="text-lg font-bold text-green-700">{{ news.author || 'Unknown' }}</div>
              <div class="text-xs text-green-600">Author</div>
            </div>

            <div class="text-center p-4 bg-gradient-to-br from-purple-50 to-pink-50 rounded-xl border border-purple-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <FileText class="h-4 w-4 text-purple-600" />
              </div>
              <div class="text-lg font-bold text-purple-700">{{ news.files?.length || 0 }}</div>
              <div class="text-xs text-purple-600">Media Files</div>
            </div>

            <div class="text-center p-4 bg-gradient-to-br from-orange-50 to-red-50 rounded-xl border border-orange-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-red-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <Star class="h-4 w-4 text-orange-600" />
              </div>
              <div class="text-lg font-bold text-orange-700">{{ news.is_featured ? 'Yes' : 'No' }}</div>
              <div class="text-xs text-orange-600">Featured</div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>

    <!-- File Preview Modal -->
    <Dialog :open="showPreviewModal" @update:open="showPreviewModal = false">
      <DialogContent class="max-w-4xl max-h-[90vh] overflow-hidden">
        <DialogHeader>
          <DialogTitle>{{ selectedFile?.original_name }}</DialogTitle>
          <DialogDescription v-if="selectedFile?.alt_text">
            {{ selectedFile.alt_text }}
          </DialogDescription>
        </DialogHeader>
        
        <div class="relative max-h-[60vh] overflow-hidden">
          <!-- Image Preview -->
          <img
            v-if="selectedFile?.type === 'image'"
            :src="selectedFile.full_path"
            :alt="selectedFile.alt_text || news.title"
            class="w-full h-full object-contain rounded-lg"
          />
          
          <!-- Video Preview -->
          <video
            v-else-if="selectedFile?.type === 'video'"
            :src="selectedFile.full_path"
            class="w-full h-full object-contain rounded-lg"
            controls
            preload="metadata"
          />
          
          <!-- Document Preview -->
          <div v-else class="w-full h-full flex items-center justify-center bg-gray-50 rounded-lg">
            <div class="text-center">
              <File class="w-16 h-16 text-gray-400 mx-auto mb-4" />
              <p class="text-lg font-medium text-gray-900 mb-2">{{ selectedFile?.original_name }}</p>
              <p class="text-sm text-gray-500 mb-4">{{ selectedFile?.formatted_file_size }}</p>
              <Button @click="downloadFile(selectedFile)" class="rounded-xl">
                <Download class="w-4 h-4 mr-2" />
                Download File
              </Button>
            </div>
          </div>
        </div>
        
        <DialogFooter>
          <Button @click="showPreviewModal = false" variant="outline">Close</Button>
          <Button @click="downloadFile(selectedFile)" v-if="selectedFile?.type !== 'image' && selectedFile?.type !== 'video'">
            <Download class="w-4 h-4 mr-2" />
            Download
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Delete Confirmation Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = false">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete Article</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete "{{ news.title }}"? This action cannot be undone.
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
  ImageIcon,
    Video,
    File,
    Download,
  ExternalLink,
  Newspaper,
  Plus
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

// Breadcrumbs
const breadcrumbs = [
  { title: 'Gallery', href: '/news' },
  { title: 'News & Articles', href: '/news' },
  { title: 'View', href: '#' },
]

// Reactive state
const showDeleteModal = ref(false)
const showPreviewModal = ref(false)
const selectedFile = ref<NewsFile | null>(null)
const isDeleting = ref(false)

// Methods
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

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
}

const openFilePreview = (file: NewsFile) => {
  selectedFile.value = file
  showPreviewModal.value = true
}

const downloadFile = (file: NewsFile | null) => {
  if (!file) return
        const link = document.createElement('a')
  link.href = file.full_path
  link.download = file.original_name
        link.click()
}
</script>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.prose {
    color: #374151;
  line-height: 1.625;
}

.prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
    color: #111827;
  font-weight: 600;
}

.prose p {
  margin-bottom: 1rem;
}

.prose ul, .prose ol {
  margin-bottom: 1rem;
  padding-left: 1.5rem;
}

.prose li {
    margin-bottom: 0.5rem;
}

.prose blockquote {
  border-left: 4px solid #d1d5db;
  padding-left: 1rem;
    font-style: italic;
    color: #4b5563;
}

.prose img {
  border-radius: 0.5rem;
  box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}
</style>

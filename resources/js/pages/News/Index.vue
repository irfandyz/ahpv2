<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { 
    Search, 
    Plus, 
    Filter, 
    Calendar, 
    User, 
    Eye, 
    Edit, 
    Trash2, 
    Star, 
    StarOff, 
    EyeOff, 
    Eye as EyeIcon,
    FileText,
    Image as ImageIcon,
    Video,
    File,
    MoreHorizontal,
    ChevronLeft,
    ChevronRight
} from 'lucide-vue-next'
import FloatingActions from '@/components/FloatingActions.vue'
import { useRole } from '@/composables/useRole'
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
    news: {
        data: News[]
        current_page: number
        last_page: number
        per_page: number
        total: number
        links: any[]
    }
    filters: {
        search?: string
        status?: string
        featured?: string
        date_from?: string
        date_to?: string
    }
}

const props = defineProps<Props>()

const { canManageContent } = useRole()

// Reactive state
const searchQuery = ref(props.filters.search || '')
const statusFilter = ref(props.filters.status || 'all')
const featuredFilter = ref(props.filters.featured || 'all')
const dateFrom = ref(props.filters.date_from || '')
const dateTo = ref(props.filters.date_to || '')
const showFilters = ref(false)
const showDeleteModal = ref(false)
const newsToDelete = ref<News | null>(null)
const isDeleting = ref(false)

// Computed properties
const filteredNews = computed(() => {
    return props.news.data
})

const statusOptions = [
    { value: 'all', label: 'All Status' },
    { value: 'published', label: 'Published' },
    { value: 'draft', label: 'Draft' }
]

const featuredOptions = [
    { value: 'all', label: 'All News' },
    { value: 'true', label: 'Featured Only' },
    { value: 'false', label: 'Regular Only' }
]

// Methods
const performSearch = () => {
    router.get(route('news.index'), {
        search: searchQuery.value,
        status: statusFilter.value,
        featured: featuredFilter.value,
        date_from: dateFrom.value,
        date_to: dateTo.value
    }, {
        preserveState: true,
        replace: true
    })
}

const clearFilters = () => {
    searchQuery.value = ''
    statusFilter.value = 'all'
    featuredFilter.value = 'all'
    dateFrom.value = ''
    dateTo.value = ''
    performSearch()
}

const confirmDelete = (news: News) => {
    newsToDelete.value = news
    showDeleteModal.value = true
}

const deleteNews = () => {
    if (!newsToDelete.value) return
    
    isDeleting.value = true
    router.delete(route('news.destroy', newsToDelete.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false
            newsToDelete.value = null
            isDeleting.value = false
        },
        onError: () => {
            isDeleting.value = false
        }
    })
}

const toggleFeatured = (news: News) => {
    router.patch(route('news.toggle-featured', news.id), {}, {
        preserveState: true
    })
}

const toggleStatus = (news: News) => {
    router.patch(route('news.toggle-status', news.id), {}, {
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

// Cover image helper (ambil gambar pertama jika ada)
const getCoverImage = (news: News) => {
    const img = news.files?.find(f => f.type === 'image')
    return img ? img.full_path : ''
}

// Lifecycle
onMounted(() => {
    // Remove global event listener that was causing redirects
    // The search functionality is now handled by individual input @input events
})
</script>

<template>
    <AppLayout>
        <Head title="News & Articles" />
        
        <div class="space-y-6 p-5">
            <!-- Header -->
            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-slate-50 via-white to-gray-50 border border-slate-200/60">
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
                <div class="relative px-8 py-12 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
                    <div>
                        <h1 class="text-4xl font-serif font-light tracking-tight text-slate-900 mb-2">News & Articles</h1>
                        <p class="text-slate-600 text-lg font-light">Curated insights, updates, and stories</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <Button @click="showFilters = !showFilters" variant="outline" class="flex items-center gap-2 rounded-lg border-slate-300 hover:border-slate-400 bg-white/80 backdrop-blur-sm">
                            <Filter class="h-4 w-4" />
                            Filters
                        </Button>
                        <Link 
                            v-if="canManageContent()"
                            :href="route('news.create')" 
                            class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-6 py-3 rounded-lg font-medium shadow-sm transition-all duration-200"
                        >
                            <Plus class="h-4 w-4" />
                            Create Article
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Filters Panel -->
            <div v-if="showFilters" class="bg-white border border-gray-200 rounded-xl p-6 space-y-4 shadow-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <div class="relative">
                            <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                            <Input
                                v-model="searchQuery"
                                placeholder="Search articles..."
                                class="pl-10"
                                @input="performSearch"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select 
                            v-model="statusFilter" 
                            @change="performSearch"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Featured</label>
                        <select 
                            v-model="featuredFilter" 
                            @change="performSearch"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option v-for="option in featuredOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date Range</label>
                        <div class="flex gap-2">
                            <Input
                                v-model="dateFrom"
                                type="date"
                                placeholder="From"
                                @change="performSearch"
                            />
                            <Input
                                v-model="dateTo"
                                type="date"
                                placeholder="To"
                                @change="performSearch"
                            />
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                    <Button @click="clearFilters" variant="outline" size="sm">
                        Clear Filters
                    </Button>
                    <div class="text-sm text-gray-500">
                        {{ props.news.total }} articles found
                    </div>
                </div>
            </div>

            <!-- News Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <Card v-for="news in filteredNews" :key="news.id" class="group overflow-hidden rounded-xl bg-white hover:shadow-lg transition-all duration-300 border border-slate-200/80 hover:border-slate-300 shadow-sm hover:shadow-xl hover:-translate-y-1">
                    <div class="h-px w-full bg-gradient-to-r from-transparent via-slate-200 to-transparent"></div>

                    <CardHeader class="pb-4">
                        <div class="flex items-start justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start gap-3 mb-2">
                                    <CardTitle class="text-xl font-serif font-medium text-slate-900 line-clamp-2 group-hover:text-slate-700 transition-colors leading-tight">
                                        {{ news.title }}
                                    </CardTitle>
                                    <span v-if="news.is_featured" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-full bg-slate-100 text-slate-700 border border-slate-200 shadow-sm">
                                        <Star class="h-3 w-3" /> Featured
                                    </span>
                                </div>
                                <CardDescription class="text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ news.excerpt }}
                                </CardDescription>
                            </div>
                            <div class="flex items-center gap-1 ml-3">
                                <span :class="getStatusColor(news.status) + ' text-xs px-2.5 py-1 rounded-full border border-slate-200'">
                                    {{ news.status }}
                                </span>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="pt-0">
                        <div class="flex items-center gap-6 text-sm text-slate-500 mb-4">
                            <div class="flex items-center gap-2">
                                <Calendar class="h-4 w-4" />
                                {{ formatDate(news.date) }}
                            </div>
                            <div v-if="news.author" class="flex items-center gap-2">
                                <User class="h-4 w-4" />
                                {{ news.author }}
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <div class="flex items-center gap-4">
                                <Link
                                    :href="route('news.show', news.id)"
                                    class="inline-flex items-center gap-2 text-sm text-slate-700 hover:text-slate-900 font-medium transition-colors"
                                >
                                    <Eye class="h-4 w-4" />
                                    View
                                </Link>
                                <Link
                                    v-if="canManageContent()"
                                    :href="route('news.edit', news.id)"
                                    class="inline-flex items-center gap-2 text-sm text-slate-600 hover:text-slate-800 font-medium transition-colors"
                                >
                                    <Edit class="h-4 w-4" />
                                    Edit
                                </Link>
                            </div>
                            <Button
                                v-if="canManageContent()"
                                @click="confirmDelete(news)"
                                variant="outline"
                                size="sm"
                                class="h-8 w-8 p-0 rounded-lg text-slate-500 hover:text-slate-700 hover:bg-slate-50 border-slate-200"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Empty State -->
            <div v-if="filteredNews.length === 0" class="text-center py-16 bg-white border border-dashed border-gray-200 rounded-2xl">
                <div class="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <FileText class="h-12 w-12 text-gray-400" />
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-1">No articles found</h3>
                <p class="text-gray-500 mb-6">Try adjusting filters or create a new article.</p>
                <Link 
                    v-if="canManageContent()"
                    :href="route('news.create')" 
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium"
                >
                    <Plus class="h-4 w-4" />
                    Create Article
                </Link>
            </div>

            <!-- Pagination -->
            <div v-if="props.news.last_page > 1" class="flex items-center justify-between">
                <div class="text-sm text-gray-500">
                    Showing {{ (props.news.current_page - 1) * props.news.per_page + 1 }} to 
                    {{ Math.min(props.news.current_page * props.news.per_page, props.news.total) }} of 
                    {{ props.news.total }} results
                </div>
                <div class="flex items-center gap-2">
                    <Link
                        v-if="props.news.current_page > 1"
                        :href="props.news.links[0].url"
                        class="inline-flex items-center gap-1 px-3 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors border border-gray-200"
                    >
                        <ChevronLeft class="h-4 w-4" />
                        Previous
                    </Link>
                    <Link
                        v-if="props.news.current_page < props.news.last_page"
                        :href="props.news.links[props.news.links.length - 1].url"
                        class="inline-flex items-center gap-1 px-3 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors border border-gray-200"
                    >
                        Next
                        <ChevronRight class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Dialog :open="showDeleteModal" @update:open="showDeleteModal = false">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete Article</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ newsToDelete?.title }}"? This action cannot be undone.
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
    <FloatingActions v-if="canManageContent()" :create-url="route('news.create')" />
    </AppLayout>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<template>
  <Head title="News & Articles" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <!-- Modern Header with Gradient Background -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
      <div class="absolute inset-0 bg-black/20"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
          <div class="flex items-center space-x-5">
            <div class="flex-shrink-0">
              <div class="relative">
                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                  <Newspaper class="h-8 w-8 text-white" />
                </div>
              </div>
            </div>
            <div class="text-white">
              <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">News & Articles</h1>
              <p class="mt-2 text-lg text-blue-200">Stay updated with our latest news and insights</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <Link
              v-if="canManageContent()"
              :href="route('news.create')"
              class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
            >
              <Plus class="mr-3 h-5 w-5" />
              Create New Article
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
      <!-- Success/Error Messages -->
      <div v-if="($page.props.flash as any)?.success" class="mb-6 bg-green-50 border-l-4 border-green-400 rounded-lg p-4 shadow-sm">
        <p class="text-green-800 font-medium">{{ ($page.props.flash as any)?.success }}</p>
      </div>

      <div v-if="($page.props.flash as any)?.error" class="mb-6 bg-red-50 border-l-4 border-red-400 rounded-lg p-4 shadow-sm">
        <p class="text-red-800 font-medium">{{ ($page.props.flash as any)?.error }}</p>
      </div>

      <!-- Filters and Controls -->
      <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-blue-100 rounded-lg">
              <Filter class="h-5 w-5 text-blue-600" />
            </div>
            <span>Filter & Search</span>
          </CardTitle>
        </CardHeader>
        <CardContent class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Search -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Search Articles</Label>
              <div class="relative">
                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <Input
                  v-model="searchQuery"
                  placeholder="Search articles..."
                  class="pl-10 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                  @input="performSearch"
                />
              </div>
            </div>

            <!-- Status Filter -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Status</Label>
              <select 
                v-model="statusFilter" 
                @change="performSearch"
                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300 bg-white"
              >
                <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </select>
            </div>

            <!-- Featured Filter -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Featured</Label>
              <select 
                v-model="featuredFilter" 
                @change="performSearch"
                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300 bg-white"
              >
                <option v-for="option in featuredOptions" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </select>
            </div>

            <!-- Date Range -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Date Range</Label>
              <div class="flex gap-2">
                <Input
                  v-model="dateFrom"
                  type="date"
                  placeholder="From"
                  class="rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                  @change="performSearch"
                />
                <Input
                  v-model="dateTo"
                  type="date"
                  placeholder="To"
                  class="rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                  @change="performSearch"
                />
              </div>
            </div>
          </div>

          <!-- Clear Filters -->
          <div class="mt-6 flex justify-between items-center">
            <Button @click="clearFilters" variant="outline" class="px-6 py-2 rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300">
              <X class="h-4 w-4 mr-2" />
              Clear Filters
            </Button>
            <div class="text-sm text-gray-500">
              {{ props.news.total }} articles found
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- News Stats -->
      <div v-if="filteredNews.length > 0" class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Newspaper class="h-6 w-6 text-blue-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ props.news.total }}</div>
              <div class="text-sm text-gray-600">Total Articles</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Eye class="h-6 w-6 text-green-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ publishedCount }}</div>
              <div class="text-sm text-gray-600">Published</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-yellow-100 to-orange-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <FileText class="h-6 w-6 text-yellow-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ draftCount }}</div>
              <div class="text-sm text-gray-600">Drafts</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Star class="h-6 w-6 text-purple-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ featuredCount }}</div>
              <div class="text-sm text-gray-600">Featured</div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- News Grid -->
      <div v-if="filteredNews.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <Card
          v-for="news in filteredNews"
          :key="news.id"
          class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 overflow-hidden group"
        >
          <!-- Cover Image -->
          <div v-if="getCoverImage(news)" class="relative aspect-[16/9] overflow-hidden">
            <img
              :src="getCoverImage(news)"
              :alt="news.title"
              class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out"
              loading="lazy"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
            
            <!-- Featured Badge -->
            <div v-if="news.is_featured" class="absolute top-4 left-4">
              <div class="inline-flex items-center gap-1.5 bg-white/90 backdrop-blur-md text-gray-800 text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5">
                <Star class="w-3.5 h-3.5 text-yellow-600" />
                <span>Featured</span>
              </div>
            </div>

            <!-- Status Badge -->
            <div class="absolute top-4 right-4">
              <div :class="getStatusColor(news.status) + ' text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5'">
                {{ news.status }}
              </div>
            </div>

            <!-- Action Buttons Overlay -->
            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-300">
              <div class="flex space-x-3 transform translate-y-4 group-hover:translate-y-0 transition-transform duration-300">
                <Button
                  @click="viewNews(news)"
                  size="sm"
                  class="bg-white/90 backdrop-blur text-gray-800 hover:bg-white shadow-lg hover:shadow-xl border-0 rounded-xl px-4 py-2 font-medium"
                >
                  <Eye class="h-4 w-4 mr-2" />
                  View
                </Button>
                <Button
                  v-if="canManageContent()"
                  @click="editNews(news)"
                  size="sm"
                  variant="outline"
                  class="bg-white/90 backdrop-blur text-gray-800 hover:bg-white border-white/50 shadow-lg hover:shadow-xl rounded-xl px-4 py-2 font-medium"
                >
                  <Edit class="h-4 w-4 mr-2" />
                  Edit
                </Button>
              </div>
            </div>
          </div>

          <!-- No Image State -->
          <div v-else class="relative aspect-[16/9] bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
            <div class="text-center">
              <Newspaper class="w-16 h-16 text-gray-400 mx-auto mb-2" />
              <p class="text-sm font-medium text-gray-500">No Image</p>
            </div>
            
            <!-- Featured Badge -->
            <div v-if="news.is_featured" class="absolute top-4 left-4">
              <div class="inline-flex items-center gap-1.5 bg-white/90 backdrop-blur-md text-gray-800 text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5">
                <Star class="w-3.5 h-3.5 text-yellow-600" />
                <span>Featured</span>
              </div>
            </div>

            <!-- Status Badge -->
            <div class="absolute top-4 right-4">
              <div :class="getStatusColor(news.status) + ' text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5'">
                {{ news.status }}
              </div>
            </div>
          </div>

          <!-- Content -->
          <CardContent class="p-6">
            <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 text-lg leading-tight group-hover:text-blue-600 transition-colors duration-300">
              {{ news.title }}
            </h3>
            <p class="text-sm text-gray-600 line-clamp-3 leading-relaxed mb-4">
              {{ news.excerpt }}
            </p>
            
            <!-- Meta Information -->
            <div class="flex items-center gap-4 text-sm text-gray-500 mb-4">
              <div class="flex items-center gap-2">
                <Calendar class="h-4 w-4" />
                {{ formatDate(news.date) }}
              </div>
              <div v-if="news.author" class="flex items-center gap-2">
                <User class="h-4 w-4" />
                {{ news.author }}
              </div>
            </div>

            <!-- File Count -->
            <div v-if="news.files?.length > 0" class="mb-4">
              <div class="flex items-center gap-2 text-xs text-gray-500">
                <FileText class="h-3 w-3" />
                {{ news.files.length }} file{{ news.files.length > 1 ? 's' : '' }}
              </div>
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
              <div class="flex space-x-2">
                <Button 
                  v-if="canManageContent()"
                  variant="outline" 
                  size="sm" 
                  @click="editNews(news)"
                  class="rounded-xl border-gray-200 hover:border-blue-300/70 hover:bg-blue-50 text-gray-600 hover:text-blue-600 transition-all duration-200"
                >
                  <Edit class="h-4 w-4" />
                </Button>
                <Button 
                  v-if="canManageContent()"
                  variant="outline" 
                  size="sm" 
                  @click="confirmDelete(news)"
                  class="rounded-xl border-gray-200 hover:border-red-300/70 hover:bg-red-50 text-gray-600 hover:text-red-600 transition-all duration-200"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <Link
                :href="route('news.show', news.id)"
                class="text-sm text-blue-600 hover:text-blue-700 font-semibold hover:underline transition-colors duration-200 flex items-center"
              >
                Read More
                <ArrowRight class="w-4 h-4 ml-1" />
              </Link>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Empty State -->
      <Card v-else class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
        <CardContent class="p-16 text-center">
          <div class="w-24 h-24 mx-auto mb-6 bg-gradient-to-br from-blue-100 to-purple-100 rounded-full flex items-center justify-center">
            <Newspaper class="w-12 h-12 text-blue-500" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No articles found</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            {{ searchQuery || statusFilter !== 'all' || featuredFilter !== 'all' || dateFrom || dateTo ? 'Try adjusting your filters or' : '' }}
            Create your first article to start sharing news and insights.
          </p>
          <Link
            v-if="canManageContent()"
            :href="route('news.create')"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Create New Article
          </Link>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="props.news.last_page > 1" class="mt-12 flex justify-center">
        <div class="flex items-center gap-2">
          <Link
            v-if="props.news.current_page > 1"
            :href="props.news.links[0].url"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded-xl transition-all duration-300 border border-gray-200 hover:border-gray-300"
          >
            <ChevronLeft class="h-4 w-4" />
            Previous
          </Link>
          <div class="px-4 py-2 text-sm text-gray-500">
            Page {{ props.news.current_page }} of {{ props.news.last_page }}
          </div>
          <Link
            v-if="props.news.current_page < props.news.last_page"
            :href="props.news.links[props.news.links.length - 1].url"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded-xl transition-all duration-300 border border-gray-200 hover:border-gray-300"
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
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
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
  FileText,
  Newspaper,
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  X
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

// Breadcrumbs
const breadcrumbs = [
  { title: 'Gallery', href: '/news' },
  { title: 'News & Articles', href: '/news' },
]

// Reactive state
const searchQuery = ref(props.filters.search || '')
const statusFilter = ref(props.filters.status || 'all')
const featuredFilter = ref(props.filters.featured || 'all')
const dateFrom = ref(props.filters.date_from || '')
const dateTo = ref(props.filters.date_to || '')
const showDeleteModal = ref(false)
const newsToDelete = ref<News | null>(null)
const isDeleting = ref(false)

// Computed properties
const filteredNews = computed(() => {
  return props.news.data
})

const publishedCount = computed(() => {
  return props.news.data.filter(news => news.status === 'published').length
})

const draftCount = computed(() => {
  return props.news.data.filter(news => news.status === 'draft').length
})

const featuredCount = computed(() => {
  return props.news.data.filter(news => news.is_featured).length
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

const viewNews = (news: News) => {
  router.visit(route('news.show', news.id))
}

const editNews = (news: News) => {
  router.visit(route('news.edit', news.id))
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
    month: 'short',
    day: 'numeric'
  })
}

const getCoverImage = (news: News) => {
  const img = news.files?.find(f => f.type === 'image')
  return img ? img.full_path : ''
}

onMounted(() => {
  // Remove global event listener that was causing redirects
})
</script>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.line-clamp-3 {
  display: -webkit-box;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
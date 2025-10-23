<template>
  <Head title="Experiences Gallery" />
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
                  <Images class="h-8 w-8 text-white" />
                </div>
              </div>
            </div>
            <div class="text-white">
              <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Experiences Gallery</h1>
              <p class="mt-2 text-lg text-blue-200">Capture and relive your precious moments</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <Link
              v-if="canManageContent()"
              :href="route('experiences.create')"
              class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-sm text-white bg-white/10 backdrop-blur-sm border-white/20 hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/50 transition-all duration-300"
            >
              <Plus class="mr-3 h-5 w-5" />
              Add New Experience
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
      <!-- Success/Error Messages -->
      <div v-if="$page.props.flash?.success" class="mb-6 bg-green-50 border-l-4 border-green-400 rounded-lg p-4 shadow-sm">
        <p class="text-green-800 font-medium">{{ $page.props.flash.success }}</p>
      </div>

      <div v-if="$page.props.flash?.error" class="mb-6 bg-red-50 border-l-4 border-red-400 rounded-lg p-4 shadow-sm">
        <p class="text-red-800 font-medium">{{ $page.props.flash.error }}</p>
      </div>

      <!-- Filters and Controls -->
      <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-blue-100 rounded-lg">
              <Filter class="h-5 w-5 text-blue-600" />
            </div>
            <span>Filter & Sort</span>
          </CardTitle>
        </CardHeader>
        <CardContent class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Year Filter -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Filter by Year</Label>
              <select
                v-model="filters.year"
                @change="applyFilters"
                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300 bg-white"
              >
                <option value="">All Years</option>
                <option v-for="year in availableYears" :key="year" :value="year">
                  {{ year }}
                </option>
              </select>
            </div>

            <!-- Month Filter -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Filter by Month</Label>
              <select
                v-model="filters.month"
                @change="applyFilters"
                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300 bg-white"
              >
                <option value="">All Months</option>
                <option v-for="(month, index) in months" :key="index" :value="index + 1">
                  {{ month }}
                </option>
              </select>
            </div>

            <!-- Sort -->
            <div class="space-y-3">
              <Label class="text-sm font-semibold text-gray-700">Sort by</Label>
              <select
                v-model="sortBy"
                @change="applySorting"
                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300 bg-white"
              >
                <option value="date_desc">Newest First</option>
                <option value="date_asc">Oldest First</option>
                <option value="title_asc">Title A-Z</option>
                <option value="title_desc">Title Z-A</option>
              </select>
            </div>
          </div>

          <!-- Clear Filters -->
          <div class="mt-6 flex justify-end">
            <Button
              @click="clearFilters"
              variant="outline"
              class="px-6 py-2 rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300"
            >
              <X class="h-4 w-4 mr-2" />
              Clear Filters
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Gallery Stats -->
      <div v-if="experiences.data.length > 0" class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Images class="h-6 w-6 text-blue-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ experiences.data.length }}</div>
              <div class="text-sm text-gray-600">Total Experiences</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Camera class="h-6 w-6 text-green-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ totalImages }}</div>
              <div class="text-sm text-gray-600">Total Images</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Video class="h-6 w-6 text-purple-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ totalVideos }}</div>
              <div class="text-sm text-gray-600">Total Videos</div>
            </CardContent>
          </Card>

          <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-xl transition-all duration-300">
            <CardContent class="p-6 text-center">
              <div class="w-12 h-12 bg-gradient-to-br from-orange-100 to-red-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                <Calendar class="h-6 w-6 text-orange-600" />
              </div>
              <div class="text-2xl font-bold text-gray-900">{{ availableYears.length }}</div>
              <div class="text-sm text-gray-600">Years Covered</div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Gallery Grid -->
      <div v-if="experiences.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
        <Card
          v-for="experience in sortedExperiences"
          :key="experience.id"
          class="bg-white/80 backdrop-blur-sm border-0 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 overflow-hidden group cursor-pointer"
          @click="openSpotlight(experience)"
        >
          <!-- Image Container -->
          <div class="relative aspect-[4/3] overflow-hidden">
            <img
              v-if="getImageFiles(experience).length > 0"
              :src="getMediaUrl(getImageFiles(experience)[0])"
              :alt="experience.title"
              class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out"
              loading="lazy"
            />
            <video
              v-else-if="getVideoFiles(experience).length > 0"
              :src="getMediaUrl(getVideoFiles(experience)[0])"
              class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out"
              preload="metadata"
            />
            <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">
              <div class="text-center">
                <Images class="w-16 h-16 text-gray-400 mx-auto mb-2" />
                <p class="text-sm font-medium text-gray-500">No Media</p>
              </div>
            </div>

            <!-- Overlay -->
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>

            <!-- Action Buttons -->
            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-300">
              <div class="flex space-x-3 transform translate-y-4 group-hover:translate-y-0 transition-transform duration-300">
                <Button
                  @click.stop="viewExperience(experience)"
                  size="sm"
                  class="bg-white/90 backdrop-blur text-gray-800 hover:bg-white shadow-lg hover:shadow-xl border-0 rounded-xl px-4 py-2 font-medium"
                >
                  <Eye class="h-4 w-4 mr-2" />
                  View
                </Button>
                <Button
                  v-if="canManageContent()"
                  @click.stop="editExperience(experience)"
                  size="sm"
                  variant="outline"
                  class="bg-white/90 backdrop-blur text-gray-800 hover:bg-white border-white/50 shadow-lg hover:shadow-xl rounded-xl px-4 py-2 font-medium"
                >
                  <Pencil class="h-4 w-4 mr-2" />
                  Edit
                </Button>
              </div>
            </div>

            <!-- Media Count Badge -->
            <div v-if="experience.files?.length > 1" class="absolute top-4 right-4 bg-white/90 backdrop-blur text-gray-700 text-xs px-3 py-1.5 rounded-full font-semibold shadow-lg">
              +{{ experience.files.length - 1 }} more
            </div>

            <!-- Date Badge -->
            <div class="absolute top-4 left-4">
              <div class="inline-flex items-center gap-1.5 bg-white/80 backdrop-blur-md text-gray-800 text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5">
                <Calendar class="w-3.5 h-3.5 text-blue-600" />
                <span>{{ formatDate(experience.date_start) }}</span>
              </div>
            </div>
          </div>

          <!-- Content -->
          <CardContent class="p-6">
            <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 text-lg leading-tight">
              {{ experience.title }}
            </h3>
            <p v-if="experience.description" class="text-sm text-gray-600 line-clamp-3 leading-relaxed mb-4">
              {{ experience.description }}
            </p>
            
            <!-- Tags -->
            <div class="flex flex-wrap gap-2 mb-4">
              <span v-if="getImageFiles(experience).length > 0" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 ring-1 ring-green-200/60">
                {{ getImageFiles(experience).length }} Photos
              </span>
              <span v-if="getVideoFiles(experience).length > 0" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 ring-1 ring-purple-200/60">
                {{ getVideoFiles(experience).length }} Videos
              </span>
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
              <div class="flex space-x-2">
                <Button 
                  v-if="canManageContent()"
                  variant="outline" 
                  size="sm" 
                  @click.stop="editExperience(experience)"
                  class="rounded-xl border-gray-200 hover:border-blue-300/70 hover:bg-blue-50 text-gray-600 hover:text-blue-600 transition-all duration-200"
                >
                  <Pencil class="h-4 w-4" />
                </Button>
                <Button 
                  v-if="canManageContent()"
                  variant="outline" 
                  size="sm" 
                  @click.stop="confirmDeleteExperience(experience)"
                  class="rounded-xl border-gray-200 hover:border-red-300/70 hover:bg-red-50 text-gray-600 hover:text-red-600 transition-all duration-200"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <Link
                :href="route('experiences.show', experience.id)"
                @click.stop
                class="text-sm text-blue-600 hover:text-blue-700 font-semibold hover:underline transition-colors duration-200 flex items-center"
              >
                View Details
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
            <Images class="w-12 h-12 text-blue-500" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No experiences found</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            {{ filters.year || filters.month ? 'Try adjusting your filters or' : '' }}
            Create your first experience to start building your gallery.
          </p>
          <Link
            v-if="canManageContent()"
            :href="route('experiences.create')"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Add New Experience
          </Link>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="experiences.data.length > 0" class="mt-12 flex justify-center">
        <Pagination :links="experiences.links" :meta="meta" />
      </div>
    </div>

    <!-- Spotlight Modal -->
    <div
      v-if="spotlightOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/95 backdrop-blur-sm"
      @click="closeSpotlight"
    >
      <div class="relative max-w-6xl max-h-[90vh] w-full mx-4" @click.stop>
        <!-- Close Button -->
        <button
          @click="closeSpotlight"
          class="absolute -top-12 right-0 text-white hover:text-gray-300 transition-colors z-10"
        >
          <X class="w-8 h-8" />
        </button>
        
        <div v-if="selectedExperience" class="bg-white rounded-2xl overflow-hidden shadow-2xl">
          <!-- Image/Video Display -->
          <div class="relative max-h-[60vh] overflow-hidden">
            <img
              v-if="getImageFiles(selectedExperience).length > 0"
              :src="getMediaUrl(getImageFiles(selectedExperience)[0])"
              :alt="selectedExperience.title"
              class="w-full h-full object-contain"
            />
            <video
              v-else-if="getVideoFiles(selectedExperience).length > 0"
              :src="getMediaUrl(getVideoFiles(selectedExperience)[0])"
              class="w-full h-full object-contain"
              controls
            />
            
            <!-- Date Badge in Spotlight -->
            <div class="absolute top-4 left-4 inline-flex items-center gap-1.5 bg-white/85 backdrop-blur-md text-gray-900 text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5">
              <Calendar class="w-4 h-4 text-blue-600" />
              <span class="opacity-70">Start</span>
              <span class="font-semibold">{{ formatDate(selectedExperience.date_start) }}</span>
            </div>
          </div>
          
          <!-- Content -->
          <div class="p-8">
            <div class="flex items-center justify-between mb-6">
              <span class="text-sm font-semibold text-blue-600 bg-blue-50 px-3 py-1 rounded-full">
                {{ selectedExperience.formatted_date }}
              </span>
              <span v-if="selectedExperience.files?.length > 1" class="text-sm text-gray-500">
                {{ selectedExperience.files.length }} media files
              </span>
            </div>
            <h2 class="text-3xl font-bold text-gray-900 mb-4">{{ selectedExperience.title }}</h2>
            <p v-if="selectedExperience.description" class="text-gray-600 leading-relaxed mb-8 text-lg">
              {{ selectedExperience.description }}
            </p>
            
            <!-- Actions -->
            <div class="flex space-x-4">
              <Button @click="viewExperience(selectedExperience)" class="flex-1 h-12 rounded-xl">
                <Eye class="w-5 h-5 mr-2" />
                View Details
              </Button>
              <Button 
                v-if="canManageContent()"
                @click="editExperience(selectedExperience)" 
                variant="outline" 
                class="flex-1 h-12 rounded-xl"
              >
                <Pencil class="w-5 h-5 mr-2" />
                Edit
              </Button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = false">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete Experience</DialogTitle>
          <DialogDescription>
            Apakah Anda yakin ingin menghapus "{{ experienceToDelete?.title }}"? Tindakan ini tidak dapat dibatalkan.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button @click="showDeleteModal = false" variant="outline">Batal</Button>
          <Button @click="deleteExperience" :disabled="isDeleting" variant="destructive">
            <div v-if="isDeleting" class="h-4 w-4 mr-2 border-2 border-white border-t-transparent rounded-full animate-spin" />
            <Trash2 v-else class="h-4 w-4 mr-2" />
            {{ isDeleting ? 'Deleting...' : 'Delete' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { 
  Plus, 
  Images, 
  Pencil, 
  Trash2, 
  X, 
  Eye, 
  Calendar, 
  Filter,
  Camera,
  Video,
  ArrowRight
} from 'lucide-vue-next'
import Pagination from '@/components/Pagination.vue'
import { useRole } from '@/composables/useRole'

const props = defineProps({
  experiences: Object,
  availableYears: Array,
  filters: Object,
  meta: Object
})

const { canManageContent } = useRole()

// Reactive variables
const sortBy = ref('date_desc')
const spotlightOpen = ref(false)
const selectedExperience = ref(null)
const showDeleteModal = ref(false)
const experienceToDelete = ref(null)
const isDeleting = ref(false)

// Breadcrumbs
const breadcrumbs = [
  { title: 'Gallery', href: '/experiences' },
  { title: 'Experiences', href: '/experiences' },
]

// Months array
const months = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
]

// Filters
const filters = ref({
  year: props.filters.year || '',
  month: props.filters.month || ''
})

// Helper functions
const getImageFiles = (experience) => {
  return experience.files?.filter(file => file.type === 'image') || []
}

const getVideoFiles = (experience) => {
  return experience.files?.filter(file => file.type === 'video') || []
}

const getMediaUrl = (file) => {
  if (!file) return ''
  return file.file_url || (file.file ? `/storage/${file.file}` : '')
}

const formatDate = (date) => {
  if (!date) return ''
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: '2-digit'
  })
}

// Computed properties
const sortedExperiences = computed(() => {
  if (!props.experiences?.data) return []
  
  const experiences = [...props.experiences.data]
  
  switch (sortBy.value) {
    case 'date_asc':
      return experiences.sort((a, b) => new Date(a.date) - new Date(b.date))
    case 'date_desc':
      return experiences.sort((a, b) => new Date(b.date) - new Date(a.date))
    case 'title_asc':
      return experiences.sort((a, b) => a.title.localeCompare(b.title))
    case 'title_desc':
      return experiences.sort((a, b) => b.title.localeCompare(a.title))
    default:
      return experiences
  }
})

const totalImages = computed(() => {
  return props.experiences?.data?.reduce((total, experience) => {
    return total + getImageFiles(experience).length
  }, 0) || 0
})

const totalVideos = computed(() => {
  return props.experiences?.data?.reduce((total, experience) => {
    return total + getVideoFiles(experience).length
  }, 0) || 0
})

// Methods
const applyFilters = () => {
  router.get(route('experiences.index'), filters.value, {
    preserveState: true,
    replace: true
  })
}

const clearFilters = () => {
  filters.value = { year: '', month: '' }
  applyFilters()
}

const applySorting = () => {
  // Sorting is handled by computed property
}

const viewExperience = (experience) => {
  router.visit(route('experiences.show', experience.id))
}

const editExperience = (experience) => {
  router.visit(route('experiences.edit', experience.id))
}

const confirmDeleteExperience = (experience) => {
  experienceToDelete.value = experience
  showDeleteModal.value = true
}

const deleteExperience = () => {
  if (!experienceToDelete.value || isDeleting.value) return
  isDeleting.value = true
  router.delete(route('experiences.destroy', experienceToDelete.value.id), {
    preserveScroll: true,
    onFinish: () => {
      isDeleting.value = false
      showDeleteModal.value = false
      experienceToDelete.value = null
    }
  })
}

// Spotlight functions
const openSpotlight = (experience) => {
  selectedExperience.value = experience
  spotlightOpen.value = true
}

const closeSpotlight = () => {
  spotlightOpen.value = false
  selectedExperience.value = null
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

.line-clamp-3 {
  display: -webkit-box;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
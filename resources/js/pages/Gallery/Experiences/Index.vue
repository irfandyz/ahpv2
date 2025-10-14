<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head title="Experiences Gallery" />

    <div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
      <div class="space-y-8 p-6">
        <!-- Header -->
        <div class="flex flex-col space-y-6 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
          <div class="space-y-2">
            <h1 class="text-4xl font-bold bg-gradient-to-r from-gray-900 to-gray-600 bg-clip-text text-transparent">
              Experiences Gallery
            </h1>
            <p class="text-lg text-gray-600">Capture and relive your precious moments</p>
          </div>
          <Link
            v-if="canManageContent()"
            :href="route('experiences.create')"
            class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-xl hover:from-blue-700 hover:to-purple-700 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="mr-2 h-5 w-5" />
            Add New Experience
          </Link>
        </div>

        <!-- Success/Error Messages -->
        <div v-if="$page.props.flash?.success" class="bg-green-50 border-l-4 border-green-400 rounded-lg p-4 shadow-sm">
          <p class="text-green-800 font-medium">{{ $page.props.flash.success }}</p>
        </div>

        <div v-if="$page.props.flash?.error" class="bg-red-50 border-l-4 border-red-400 rounded-lg p-4 shadow-sm">
          <p class="text-red-800 font-medium">{{ $page.props.flash.error }}</p>
        </div>

        <!-- Search and Filters -->
        <Card class="shadow-lg border-0 bg-white/80 backdrop-blur-sm">
          <CardContent class="p-6">
            <div class="flex flex-col space-y-6 sm:flex-row sm:items-end sm:space-y-0 sm:space-x-6">
              <div class="flex-1 min-w-48">
                <label class="block text-sm font-semibold text-gray-700 mb-3">Filter by Year</label>
                <select
                  v-model="filters.year"
                  @change="applyFilters"
                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-500 transition-all duration-200 bg-white"
                >
                  <option value="">All Years</option>
                  <option v-for="year in availableYears" :key="year" :value="year">
                    {{ year }}
                  </option>
                </select>
              </div>
              <div class="flex-1 min-w-48">
                <label class="block text-sm font-semibold text-gray-700 mb-3">Filter by Month</label>
                <select
                  v-model="filters.month"
                  @change="applyFilters"
                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-500 transition-all duration-200 bg-white"
                >
                  <option value="">All Months</option>
                  <option v-for="(month, index) in months" :key="index" :value="index + 1">
                    {{ month }}
                  </option>
                </select>
              </div>
              <div class="flex items-end">
                <Button
                  @click="clearFilters"
                  variant="outline"
                  class="shrink-0 px-6 py-3 border-2 border-gray-300 hover:border-gray-400 rounded-xl transition-all duration-200"
                >
                  <X class="mr-2 h-4 w-4" />
                  Clear Filters
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Gallery Controls -->
        <div v-if="experiences.data.length > 0" class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
          <div class="flex items-center space-x-4">
            <h2 class="text-2xl font-bold text-gray-800">{{ experiences.data.length }} Experiences</h2>
          </div>
          <div class="flex items-center space-x-2">
            <label class="text-sm font-medium text-gray-700">Sort by:</label>
            <select
              v-model="sortBy"
              @change="applySorting"
              class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="date_desc">Newest First</option>
              <option value="date_asc">Oldest First</option>
              <option value="title_asc">Title A-Z</option>
              <option value="title_desc">Title Z-A</option>
            </select>
          </div>
        </div>

        <!-- Gallery Tiles -->
        <div v-if="experiences.data.length > 0" class="columns-1 sm:columns-2 lg:columns-3 xl:columns-4 gap-8 space-y-8">
          <div
            v-for="experience in sortedExperiences"
            :key="experience.id"
            class="break-inside-avoid group cursor-pointer"
            @click="openLightbox(experience)"
          >
            <div class="bg-white rounded-3xl shadow-[0_10px_30px_rgba(2,6,23,0.06)] hover:shadow-[0_20px_40px_rgba(2,6,23,0.12)] transition-all duration-500 ease-out transform hover:-translate-y-1.5 hover:scale-[1.005] overflow-hidden relative ring-1 ring-slate-200/60 hover:ring-blue-300/40">
              <!-- Gradient Border Effect -->
              <div class="absolute inset-0 bg-gradient-to-r from-blue-500/20 via-purple-500/20 to-pink-500/20 rounded-3xl p-[2px] opacity-0 group-hover:opacity-100 transition-opacity duration-500">
                <div class="bg-white rounded-[22px] h-full w-full"></div>
              </div>
              
              <!-- Card Content -->
              <div class="relative z-10">
                <!-- Image Container -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-50 to-slate-100 rounded-2xl m-3 ring-1 ring-slate-200/60">
                  <img
                    v-if="getImageFiles(experience).length > 0"
                    :src="getMediaUrl(getImageFiles(experience)[0])"
                    :alt="experience.title"
                    class="w-full object-cover aspect-[4/3] rounded-2xl group-hover:scale-[1.04] transition-transform duration-700 ease-out"
                    loading="lazy"
                  />
                  <video
                    v-else-if="getVideoFiles(experience).length > 0"
                    :src="getMediaUrl(getVideoFiles(experience)[0])"
                    class="w-full object-cover aspect-[4/3] rounded-2xl group-hover:scale-[1.02] transition-transform duration-700 ease-out"
                    preload="metadata"
                  />
                  <div v-else class="w-full aspect-[4/3] flex items-center justify-center text-slate-400 rounded-2xl bg-white">
                    <div class="text-center">
                      <Images class="w-16 h-16 opacity-40 mx-auto mb-2" />
                      <p class="text-sm font-medium">No Media</p>
                    </div>
                  </div>
                  
                  <!-- Elegant Overlay -->
                  <div class="pointer-events-none absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-black/10 to-transparent rounded-2xl"></div>
                  </div>
                  
                  <!-- Action Buttons Overlay -->
                  <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-500">
                    <div class="flex space-x-3 transform translate-y-4 group-hover:translate-y-0 transition-transform duration-500">
                      <Button
                        @click.stop="viewExperience(experience)"
                        size="sm"
                        class="bg-white/90 backdrop-blur text-slate-800 hover:bg-white shadow-lg hover:shadow-xl border-0 rounded-xl px-4 py-2 font-medium"
                      >
                        <Eye class="h-4 w-4 mr-2" />
                        View
                      </Button>
                      <Button
                        v-if="canManageContent()"
                        @click.stop="editExperience(experience)"
                        size="sm"
                        variant="outline"
                        class="bg-white/90 backdrop-blur text-slate-800 hover:bg-white border-white/50 shadow-lg hover:shadow-xl rounded-xl px-4 py-2 font-medium"
                      >
                        <Pencil class="h-4 w-4 mr-2" />
                        Edit
                      </Button>
                    </div>
                  </div>

                  <!-- Media Count Badge -->
                  <div v-if="experience.files?.length > 1" class="absolute top-4 right-4 bg-white/90 backdrop-blur text-slate-700 text-xs px-3 py-1.5 rounded-full font-semibold shadow-lg ring-1 ring-slate-200/60">
                    +{{ experience.files.length - 1 }} more
                  </div>

                  <!-- Date Badges -->
                  <div class="absolute top-4 left-4">
                    <div class="inline-flex items-center gap-1.5 bg-white/80 backdrop-blur-md text-slate-800 text-[11px] px-2.5 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5">
                      <Calendar class="w-3.5 h-3.5 text-blue-600" />
                      <span class="opacity-70">Start</span>
                      <span class="font-semibold">{{ formatDate(experience.date_start) }}</span>
                    </div>
                  </div>
                </div>

                <!-- Content Section -->
                <div class="p-6 pt-4">
                  <h3 class="font-semibold text-slate-900 mb-2 line-clamp-2 text-[1.06rem] leading-tight tracking-tight">
                    {{ experience.title }}
                  </h3>
                  <p v-if="experience.description" class="text-[13px] text-slate-600/95 line-clamp-3 leading-relaxed mb-5">
                    {{ experience.description }}
                  </p>
                  
                  <!-- Tags/Status -->
                  <div class="flex flex-wrap gap-2 mb-2">
                    <span v-if="getImageFiles(experience).length > 0" class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium bg-green-50 text-green-700 ring-1 ring-green-200/60">
                      {{ getImageFiles(experience).length }} Photos
                    </span>
                    <span v-if="getVideoFiles(experience).length > 0" class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium bg-purple-50 text-purple-700 ring-1 ring-purple-200/60">
                      {{ getVideoFiles(experience).length }} Videos
                    </span>
                  </div>
                </div>

                <!-- Actions Footer -->
                <div class="px-6 pb-6 pt-4 flex items-center justify-between border-t border-slate-100/70">
                  <div class="flex space-x-2">
                    <Button 
                      v-if="canManageContent()"
                      variant="outline" 
                      size="sm" 
                      @click.stop="editExperience(experience)"
                      class="rounded-xl border-slate-200 hover:border-blue-300/70 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition-all duration-200"
                    >
                      <Pencil class="h-4 w-4" />
                    </Button>
                    <Button 
                      v-if="canManageContent()"
                      variant="outline" 
                      size="sm" 
                      @click.stop="confirmDeleteExperience(experience)"
                      class="rounded-xl border-slate-200 hover:border-red-300/70 hover:bg-red-50 text-slate-600 hover:text-red-600 transition-all duration-200"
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
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <Card v-else class="shadow-lg border-0 bg-white/80 backdrop-blur-sm">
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
              class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-xl hover:from-blue-700 hover:to-purple-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
            >
              <Plus class="w-6 h-6 mr-3" />
              Add New Experience
            </Link>
          </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="experiences.data.length > 0" class="flex justify-center pt-8">
          <Pagination :links="experiences.links" :meta="meta" />
        </div>
      </div>
    </div>

    <!-- Lightbox Modal -->
    <div
      v-if="lightboxOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-90 backdrop-blur-sm"
      @click="closeLightbox"
    >
      <div class="relative max-w-4xl max-h-[90vh] w-full mx-4" @click.stop>
        <button
          @click="closeLightbox"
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
            <!-- Start Date Badge in Lightbox -->
            <div class="absolute top-4 left-4 inline-flex items-center gap-1.5 bg-white/85 backdrop-blur-md text-slate-900 text-xs px-3 py-1.5 rounded-full font-medium shadow ring-1 ring-black/5">
              <Calendar class="w-4 h-4 text-blue-600" />
              <span class="opacity-70">Start</span>
              <span class="font-semibold">{{ formatDate(selectedExperience.date_start) }}</span>
            </div>
          </div>
          
          <!-- Content -->
          <div class="p-6">
            <div class="flex items-center justify-between mb-4">
              <span class="text-sm font-semibold text-blue-600 bg-blue-50 px-3 py-1 rounded-full">
                {{ selectedExperience.formatted_date }}
              </span>
              <span v-if="selectedExperience.files?.length > 1" class="text-sm text-gray-500">
                {{ selectedExperience.files.length }} media files
              </span>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-3">{{ selectedExperience.title }}</h2>
            <p v-if="selectedExperience.description" class="text-gray-600 leading-relaxed mb-6">
              {{ selectedExperience.description }}
            </p>
            
            <!-- Actions -->
            <div class="flex space-x-3">
              <Button @click="viewExperience(selectedExperience)" class="flex-1">
                <Eye class="w-4 h-4 mr-2" />
                View Details
              </Button>
              <Button @click="editExperience(selectedExperience)" variant="outline" class="flex-1">
                <Pencil class="w-4 h-4 mr-2" />
                Edit
              </Button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
  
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
</template>

<script setup>
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { Plus, Images, Pencil, Trash2, X, Eye, Calendar } from 'lucide-vue-next'
import Pagination from '@/components/Pagination.vue'
import { useRole } from '@/composables/useRole'
const props = defineProps({
  experiences: Object,
  availableYears: Array,
  filters: Object,
  meta: Object
})

const { canManageContent } = useRole()

// New reactive variables for enhanced gallery functionality
const sortBy = ref('date_desc')
const lightboxOpen = ref(false)
const selectedExperience = ref(null)

// Helper functions to filter files by type
const getImageFiles = (experience) => {
  return experience.files?.filter(file => file.type === 'image') || []
}

const getVideoFiles = (experience) => {
  return experience.files?.filter(file => file.type === 'video') || []
}

// Build media URL with fallback if file_url is absent
const getMediaUrl = (file) => {
  if (!file) return ''
  return file.file_url || (file.file ? `/storage/${file.file}` : '')
}

// Format date for badges
const formatDate = (date) => {
  if (!date) return ''
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: '2-digit'
  })
}

const breadcrumbItems = [
  {
    title: 'Gallery',
    href: '#',
  },
  {
    title: 'Experiences',
    href: '/experiences',
  },
]

const months = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
]

const filters = ref({
  year: props.filters.year || '',
  month: props.filters.month || ''
})

// Computed property for sorted experiences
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
  // Sorting is handled by computed property, no need to make API call
}

const viewExperience = (experience) => {
  router.visit(route('experiences.show', experience.id))
}

const editExperience = (experience) => {
  router.visit(route('experiences.edit', experience.id))
}

const showDeleteModal = ref(false)
const experienceToDelete = ref(null)
const isDeleting = ref(false)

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

// Lightbox functions
const openLightbox = (experience) => {
  selectedExperience.value = experience
  lightboxOpen.value = true
}

const closeLightbox = () => {
  lightboxOpen.value = false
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
</style>

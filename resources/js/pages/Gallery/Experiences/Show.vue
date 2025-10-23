<template>
  <Head :title="experience.title" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <!-- Modern Header with Gradient Background -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
      <div class="absolute inset-0 bg-black/20"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center">
          <div class="flex items-center justify-center mb-6">
            <div class="p-4 bg-white/10 backdrop-blur-sm rounded-2xl">
              <Images class="h-12 w-12 text-white" />
            </div>
          </div>
          <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
            {{ experience.title }}
          </h1>
          <p class="text-xl text-white/80 mb-8">
            {{ experience.formatted_date }}
          </p>
          <p class="text-lg text-white/70">
            {{ formatDate(experience.date_start) }} - {{ formatDate(experience.date_end) }}
          </p>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
      <!-- Action Buttons -->
      <div class="mb-8 flex flex-col sm:flex-row gap-4 justify-end">
        <Link
          v-if="canManageContent()"
          :href="route('experiences.edit', experience.id)"
          class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1 font-semibold"
        >
          <Pencil class="w-5 h-5 mr-2" />
          Edit Experience
        </Link>
        <Link
          :href="route('experiences.index')"
          class="inline-flex items-center px-6 py-3 bg-white/80 backdrop-blur-sm text-gray-700 border border-gray-200 rounded-xl hover:bg-white hover:border-gray-300 transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1 font-semibold"
        >
          <ArrowLeft class="w-5 h-5 mr-2" />
          Back to Gallery
        </Link>
      </div>

      <!-- Description -->
      <Card v-if="experience.description" class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-blue-100 rounded-lg">
              <FileText class="h-5 w-5 text-blue-600" />
            </div>
            <span>Description</span>
          </CardTitle>
        </CardHeader>
        <CardContent class="p-8">
          <p class="text-gray-700 whitespace-pre-wrap text-lg leading-relaxed">{{ experience.description }}</p>
        </CardContent>
      </Card>

      <!-- Media Gallery -->
      <Card v-if="experience.files && experience.files.length > 0" class="bg-white/80 backdrop-blur-sm border-0 shadow-xl mb-8">
        <CardHeader class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-100/50">
          <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
            <div class="p-2 bg-emerald-100 rounded-lg">
              <Camera class="h-5 w-5 text-emerald-600" />
            </div>
            <span>Media Gallery</span>
          </CardTitle>
          <CardDescription class="text-gray-600 mt-2">
            {{ experience.files.length }} files • Click on images to view in full screen
          </CardDescription>
        </CardHeader>
        <CardContent class="p-8">
          <!-- Thumbnail Grid -->
          <div class="mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">All Media ({{ experience.files.length }} files)</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
              <button
                v-for="(file, index) in experience.files"
                :key="file.id"
                @click="openSpotlightWithFile(file)"
                class="aspect-square rounded-xl overflow-hidden border-2 border-gray-200 hover:border-blue-300 transition-all duration-300 hover:scale-105 hover:shadow-lg group"
              >
                <!-- Image Thumbnail -->
                <img
                  v-if="file.type === 'image'"
                  :src="getMediaUrl(file)"
                  :alt="experience.title"
                  class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                />
                <!-- Video Thumbnail -->
                <video
                  v-else-if="file.type === 'video'"
                  :src="getMediaUrl(file)"
                  class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                  preload="metadata"
                />
                
                <!-- Play Icon for Videos -->
                <div v-if="file.type === 'video'" class="absolute inset-0 flex items-center justify-center">
                  <div class="w-12 h-12 bg-white/90 backdrop-blur-sm rounded-full flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300">
                    <Play class="w-6 h-6 text-gray-700 ml-1" />
                  </div>
                </div>

                <!-- File Type Badge -->
                <div class="absolute top-2 right-2">
                  <span v-if="file.type === 'image'" class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 ring-1 ring-green-200/60">
                    <Camera class="w-3 h-3 mr-1" />
                    Image
                  </span>
                  <span v-else-if="file.type === 'video'" class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 ring-1 ring-purple-200/60">
                    <Video class="w-3 h-3 mr-1" />
                    Video
                  </span>
                </div>
              </button>
            </div>
          </div>

          <!-- Quick Stats -->
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="text-center p-4 bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl border border-green-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <Camera class="h-4 w-4 text-green-600" />
              </div>
              <div class="text-lg font-bold text-green-700">{{ getImageFiles().length }}</div>
              <div class="text-xs text-green-600">Images</div>
            </div>

            <div class="text-center p-4 bg-gradient-to-br from-purple-50 to-pink-50 rounded-xl border border-purple-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <Video class="h-4 w-4 text-purple-600" />
              </div>
              <div class="text-lg font-bold text-purple-700">{{ getVideoFiles().length }}</div>
              <div class="text-xs text-purple-600">Videos</div>
            </div>

            <div class="text-center p-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border border-blue-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <Calendar class="h-4 w-4 text-blue-600" />
              </div>
              <div class="text-lg font-bold text-blue-700">{{ formatDate(experience.date_start) }}</div>
              <div class="text-xs text-blue-600">Start Date</div>
            </div>

            <div class="text-center p-4 bg-gradient-to-br from-orange-50 to-red-50 rounded-xl border border-orange-200/50">
              <div class="w-8 h-8 bg-gradient-to-br from-orange-100 to-red-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                <Calendar class="h-4 w-4 text-orange-600" />
              </div>
              <div class="text-lg font-bold text-orange-700">{{ formatDate(experience.date_end) }}</div>
              <div class="text-xs text-orange-600">End Date</div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- No Media State -->
      <Card v-else class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
        <CardContent class="p-16 text-center">
          <div class="w-24 h-24 mx-auto mb-6 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
            <Images class="w-12 h-12 text-gray-400" />
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">No Media Files</h3>
          <p class="text-lg text-gray-600 mb-8 max-w-md mx-auto">
            This experience doesn't have any images or videos yet.
          </p>
          <Link
            v-if="canManageContent()"
            :href="route('experiences.edit', experience.id)"
            class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1"
          >
            <Plus class="w-6 h-6 mr-3" />
            Add Media Files
          </Link>
        </CardContent>
      </Card>
    </div>

    <!-- Spotlight Modal -->
    <div
      v-if="showSpotlight"
      class="fixed inset-0 bg-black/95 backdrop-blur-sm z-50 flex items-center justify-center p-4"
      @click="closeSpotlight"
    >
      <div class="relative max-w-6xl max-h-full">
        <!-- Close Button -->
        <button
          @click="closeSpotlight"
          class="absolute -top-12 right-0 text-white hover:text-gray-300 transition-colors z-10"
        >
          <X class="w-8 h-8" />
        </button>
        
        <!-- Image in Spotlight -->
        <img
          v-if="selectedFile.type === 'image'"
          :src="getMediaUrl(selectedFile)"
          :alt="experience.title"
          class="max-w-full max-h-full object-contain rounded-2xl shadow-2xl"
          @click.stop
        />
        <!-- Video in Spotlight -->
        <video
          v-else-if="selectedFile.type === 'video'"
          :src="getMediaUrl(selectedFile)"
          class="max-w-full max-h-full object-contain rounded-2xl shadow-2xl"
          controls
          preload="metadata"
          @click.stop
        />
        
        <!-- Spotlight Navigation -->
        <div v-if="experience.files.length > 1" class="absolute inset-y-0 -left-12 flex items-center">
          <button
            @click.stop="previousFile"
            :disabled="selectedFileIndex === 0"
            class="p-3 text-white hover:text-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-300 bg-white/10 backdrop-blur-sm rounded-r-xl hover:bg-white/20"
          >
            <ChevronLeft class="w-8 h-8" />
          </button>
        </div>
        
        <div v-if="experience.files.length > 1" class="absolute inset-y-0 -right-12 flex items-center">
          <button
            @click.stop="nextFile"
            :disabled="selectedFileIndex === experience.files.length - 1"
            class="p-3 text-white hover:text-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-300 bg-white/10 backdrop-blur-sm rounded-l-xl hover:bg-white/20"
          >
            <ChevronRight class="w-8 h-8" />
          </button>
        </div>

        <!-- File Counter in Spotlight -->
        <div v-if="experience.files.length > 1" class="absolute bottom-4 left-1/2 transform -translate-x-1/2 bg-white/90 backdrop-blur-sm text-gray-700 text-sm px-4 py-2 rounded-full font-semibold shadow-lg">
          {{ selectedFileIndex + 1 }} / {{ experience.files.length }}
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { 
  ArrowLeft, 
  Pencil, 
  Maximize, 
  ChevronLeft, 
  ChevronRight, 
  X, 
  Images, 
  Plus,
  FileText,
  Camera,
  Play,
  Video
} from 'lucide-vue-next'
import { useRole } from '@/composables/useRole'

// Breadcrumbs
const breadcrumbs = [
  { title: 'Gallery', href: '/experiences' },
  { title: 'Experiences', href: '/experiences' },
  { title: 'View', href: '#' },
]

const props = defineProps({
  experience: Object
})

const { canManageContent } = useRole()

// Reactive variables
const selectedFileIndex = ref(0)
const showSpotlight = ref(false)

// Computed properties
const selectedFile = computed(() => {
  const list = props.experience?.files || []
  if (list.length === 0) return null
  const index = Math.min(selectedFileIndex.value, list.length - 1)
  return list[index]
})

// Helper functions
const getImageFiles = () => {
  return props.experience?.files?.filter(file => file.type === 'image') || []
}

const getVideoFiles = () => {
  return props.experience?.files?.filter(file => file.type === 'video') || []
}

const getMediaUrl = (file) => {
  if (!file) return ''
  return file.file_url || (file.file ? `/storage/${file.file}` : '')
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

// Methods
const selectFile = (file) => {
  const index = props.experience?.files?.findIndex(f => f.id === file.id)
  if (index !== -1) {
    selectedFileIndex.value = index
  }
}

const nextFile = () => {
  if (selectedFileIndex.value < (props.experience?.files?.length || 0) - 1) {
    selectedFileIndex.value++
  }
}

const previousFile = () => {
  if (selectedFileIndex.value > 0) {
    selectedFileIndex.value--
  }
}

const openSpotlight = () => {
  showSpotlight.value = true
}

const openSpotlightWithFile = (file) => {
  const index = props.experience?.files?.findIndex(f => f.id === file.id)
  if (index !== -1) {
    selectedFileIndex.value = index
  }
  showSpotlight.value = true
}

const closeSpotlight = () => {
  showSpotlight.value = false
}

// Keyboard navigation
const handleKeydown = (event) => {
  if (!showSpotlight.value) return
  
  switch (event.key) {
    case 'Escape':
      closeSpotlight()
      break
    case 'ArrowLeft':
      previousFile()
      break
    case 'ArrowRight':
      nextFile()
      break
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown)
})
</script>